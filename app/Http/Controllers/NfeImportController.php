<?php

namespace App\Http\Controllers;

use App\Domain\Exceptions\DomainException;
use App\Domain\Nfe\NfeImportApplier;
use App\Domain\Nfe\NfeImportMapper;
use App\Domain\Nfe\NfeParser;
use App\Domain\Nfe\NfeValidator;
use App\Http\Requests\PreviewNfeRequest;
use App\Models\NfeImport;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class NfeImportController extends Controller
{
    private const SESSION_KEY = 'nfe_preview';

    public function __construct(
        private readonly NfeParser $parser,
        private readonly NfeValidator $validator,
        private readonly NfeImportMapper $mapper,
        private readonly NfeImportApplier $applier,
    ) {}

    public function create(): View
    {
        Gate::authorize('manage-catalog');

        return view('nfe.create');
    }

    public function example(): Response
    {
        Gate::authorize('manage-catalog');

        $path = database_path('fixtures/nfe/nfe-exemplo.xml');
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="nfe-exemplo.xml"',
        ]);
    }

    public function preview(PreviewNfeRequest $request): RedirectResponse
    {
        $xml = $this->mapper->extractXml($request);
        if ($xml === null) {
            return back()->withErrors(['xml_file' => 'Envie um arquivo XML ou cole o conteúdo da NF-e.'])->withInput();
        }

        try {
            $nfe = $this->parser->parse($xml);
        } catch (DomainException $e) {
            return back()->withErrors(['xml_file' => $e->getMessage()])->withInput();
        }

        /** @var User $user */
        $user = $request->user();
        $report = $this->validator->validate($nfe, $user->store->document);
        $request->session()->put(self::SESSION_KEY, $this->mapper->serializeNfe($nfe));

        return redirect()->route('nfe.show')->with('nfe_report', [
            'errors' => $report->errors,
            'warnings' => $report->warnings,
        ]);
    }

    public function show(Request $request): View|RedirectResponse
    {
        Gate::authorize('manage-catalog');
        /** @var User $user */
        $user = $request->user();

        $payload = $request->session()->get(self::SESSION_KEY);
        if (! is_array($payload)) {
            return redirect()->route('nfe.create')->withErrors(['xml_file' => 'Nenhuma NF-e foi carregada. Envie o XML para ver a prévia.']);
        }

        $nfe = $this->mapper->hydrateNfe($payload);
        $report = $this->validator->validate($nfe, $user->store->document);
        $alreadyImported = NfeImport::query()->where('store_id', $user->store_id)->where('access_key', $nfe->accessKey)->first();
        $products = $user->store->products()->with('category')->orderBy('name')->get();
        $categories = $user->store->categories()->orderBy('sort_order')->orderBy('name')->get();

        $items = [];
        foreach ($nfe->items as $index => $item) {
            $items[] = ['index' => $index, 'item' => $item, 'match' => $this->mapper->matchProduct($item, $products)];
        }
        $sessionReport = $request->session()->get('nfe_report');

        return view('nfe.preview', [
            'nfe' => $nfe,
            'report' => $sessionReport ?: ['errors' => $report->errors, 'warnings' => $report->warnings],
            'items' => $items,
            'products' => $products,
            'categories' => $categories,
            'alreadyImported' => $alreadyImported,
        ]);
    }

    public function apply(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        /** @var User $user */
        $user = $request->user();

        $payload = $request->session()->get(self::SESSION_KEY);
        if (! is_array($payload)) {
            return redirect()->route('nfe.create')->withErrors(['xml_file' => 'A prévia da NF-e expirou. Envie o XML novamente.']);
        }

        $nfe = $this->mapper->hydrateNfe($payload);
        $report = $this->validator->validate($nfe, $user->store->document);
        if (! $report->isValid()) {
            return redirect()->route('nfe.show')->withErrors(['nfe' => 'A NF-e tem erros que impedem a importação. Corrija o arquivo e envie novamente.']);
        }

        $existing = NfeImport::query()->where('store_id', $user->store_id)->where('access_key', $nfe->accessKey)->first();
        if ($existing) {
            return redirect()->route('nfe.show')->withErrors(['nfe' => "Esta NF-e (chave {$nfe->accessKeyFormatted()}) já foi importada em {$existing->imported_at->format('d/m/Y H:i')}."]);
        }

        $lines = $request->input('items', []);
        if (! is_array($lines) || $lines === []) {
            return back()->withErrors(['nfe' => 'Nenhum item foi enviado para importação.'])->withInput();
        }

        try {
            $outcome = $this->applier->apply($user, $nfe, $lines, $request->ip());
        } catch (DomainException|\InvalidArgumentException $e) {
            return back()->withErrors(['nfe' => $e->getMessage()])->withInput();
        }

        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('nfe.history')->with('toast', 'Entrada por NF-e concluída: '.$outcome->summary().'.');
    }

    public function history(Request $request): View
    {
        Gate::authorize('manage-catalog');
        /** @var User $user */
        $user = $request->user();

        return view('nfe.history', [
            'imports' => NfeImport::query()->where('store_id', $user->store_id)->with('user')->latest('imported_at')->paginate(20),
        ]);
    }
}
