<?php

return [
    'meta' => [
        'title' => 'Point Of Sale (P.O.S.): PDV de balcão para loja pequena e MEI',
        'description' => 'Venda no balcão, cobre em Pix, dinheiro e cartão, emita recibo e confira o caixa com a diferença na tela. Código aberto, roda no navegador e instala como app.',
    ],

    'common' => [
        'skip' => 'Ir para o conteúdo',
        'nav_label' => 'Seções da página',
        'rail_title' => 'Fita do dia',
        'login' => 'Entrar',
        'register' => 'Criar minha loja',
        'register_short' => 'Criar loja',
        'theme' => 'Alternar tema claro e escuro',
        'lang_label' => 'EN, English version',
        'lang_code' => 'EN',
        'lang_url' => '/en',
        'home' => 'Point Of Sale, página inicial',
        'real_screen' => 'Captura real do sistema, com dados de exemplo.',
    ],

    'nav' => [
        'vende' => 'Vende',
        'cobra' => 'Cobra',
        'emite' => 'Emite',
        'fecha' => 'Fecha',
        'estoque' => 'Estoque',
        'conecta' => 'Conecta',
        'limites' => 'Limites',
    ],

    'hero' => [
        'kicker' => 'PDV para loja de bairro, MEI, feira, barbearia e ateliê',
        'title_1' => 'Passe a venda.',
        'title_2' => 'Confira o caixa na hora.',
        'cta_cash' => 'Abrir o caixa',
        'lead' => 'Abra o turno com o fundo de troco, venda pelo teclado ou pelo toque, cobre em Pix, dinheiro e cartão na mesma venda e feche o dia vendo a diferença na tela.',
        'cta_secondary' => 'Ver como é a cobrança',
        'note' => 'Código aberto (licença MIT). Roda no navegador, instala como app e guarda vendas quando a internet cai.',
        'img_alt' => 'Tela de venda rápida do Point Of Sale: catálogo de produtos com busca por nome ou código de barras e a sacola com o total e o botão Cobrar',
        'caption' => 'Venda rápida. Loja de exemplo, caixa #2 aberto.',
        'points' => [
            ['key' => 'F2', 'title' => 'Busca ou código de barras', 'text' => 'Digite o nome, use o leitor USB ou a câmera do celular.'],
            ['key' => 'F6', 'title' => 'Sacola sem ruído', 'text' => 'Quantidade com mais e menos, desconto e cliente só quando você precisa.'],
            ['key' => 'F4', 'title' => 'Um botão: cobrar', 'text' => 'O total aparece grande e o botão já traz o valor.'],
        ],
        'mobile_title' => 'No celular, na feira',
        'mobile_text' => 'A mesma venda cabe no bolso. O app instala na tela inicial e, sem internet, as vendas ficam numa fila no aparelho e sincronizam sem duplicar quando a conexão volta.',
        'mobile_alt' => 'Tela de venda rápida no celular, com busca, categorias, produtos em duas colunas e a barra de cobrança',
    ],

    'cobra' => [
        'title' => 'Pix, dinheiro e cartão na mesma venda.',
        'text' => 'Lance cada pagamento parcial, veja quanto falta e o troco a devolver antes de confirmar. Valores rápidos de cédula e teclado numérico para o balcão corrido.',
        'img_alt' => 'Modal de cobrança: formas de pagamento Pix, dinheiro, débito, crédito, vale e outro, pagamentos lançados e troco a devolver',
        'pix_title' => 'Pix com QR na tela',
        'pix_text' => 'O sistema gera o BR Code estático e o QR. Quem confirma o recebimento é você, no app do seu banco. Não há confirmação automática.',
        'pix_alt' => 'Modal de cobrança Pix com valor, QR Code, código Copia e Cola e botões Copiar código e Confirmar recebido',
    ],

    'emite' => [
        'title' => 'Recibo na hora, do jeito que o cliente quiser.',
        'text' => 'Cada venda gera um comprovante. Reimprimir fica registrado.',
        'list' => [
            'Térmico de 58 ou 80 mm',
            'PDF em A4',
            'Link público, sem login, pronto para enviar no WhatsApp',
        ],
        'img_alt' => 'Recibo térmico de 80 mm com itens, subtotal, total, formas de pagamento e o aviso Comprovante interno de venda, não é documento fiscal',
        'notice_title' => 'Comprovante interno',
        'notice_text' => 'Todo recibo traz o aviso de que não é documento fiscal. O sistema não emite NFC-e, SAT nem NF-e.',
    ],

    'fecha' => [
        'title' => 'Feche o turno com a diferença na tela.',
        'text' => 'Você conta o que tem na gaveta, o sistema mostra o esperado e a diferença por forma de pagamento. Se não bate, a justificativa é obrigatória. Depois de fechado, o turno fica travado no histórico.',
        'steps' => [
            ['title' => 'Abre', 'text' => 'Fundo de troco e operador do turno.'],
            ['title' => 'Movimenta', 'text' => 'Sangria e suprimento sempre com motivo.'],
            ['title' => 'Confere', 'text' => 'Contado contra esperado, forma por forma, com calculadora de cédulas e moedas.'],
            ['title' => 'Fecha', 'text' => 'Justificativa da diferença e histórico que não se edita.'],
        ],
        'conf_alt' => 'Tela de conferência: esperado, contado e diferença por forma de pagamento, com diferença de menos R$ 4,00 em dinheiro',
        'tape_alt' => 'Fita de fechamento do turno com fundo inicial, vendas, conferência por forma de pagamento, diferença total e justificativa',
        'example' => 'Turno de exemplo, com valores fictícios.',
    ],

    'estoque' => [
        'title' => 'O estoque baixa sozinho e avisa antes de acabar.',
        'text' => 'Cada venda desconta do estoque, e cancelar a venda devolve. Defina o mínimo de cada produto e veja o que está baixo numa lista só.',
        'img_alt' => 'Lista de estoque com produtos, código, preço, barra de nível, quantidade, mínimo e etiqueta Baixo',
        'adjust_title' => 'Entrada, saída ou inventário',
        'adjust_text' => 'Chegou mercadoria? Registre a entrada pela própria lista. Contou a prateleira? Faça o inventário. Importe e exporte tudo em CSV.',
        'adjust_alt' => 'Janela Ajustar estoque com os tipos Entrada, Saída e Inventário e o campo de quantidade',
    ],

    'conecta' => [
        'title' => 'Funciona sozinho. Conecta quando você crescer.',
        'text' => 'Tudo o que o balcão faz também existe como API. Tokens por escopo, idempotência por cabeçalho e webhooks assinados com HMAC-SHA256, com tentativas de reenvio e registro das entregas.',
        'rows' => [
            ['k' => 'Impressora', 'v' => 'Impressão pelo navegador em qualquer impressora do sistema, ou driver ESC/POS 58 e 80 mm com abertura de gaveta.'],
            ['k' => 'Leitor', 'v' => 'Leitor USB (age como teclado) ou câmera do celular.'],
            ['k' => 'Eventos', 'v' => 'sale.created, sale.cancelled, cash.closed e stock.low, por webhook.'],
            ['k' => 'ERP e fiscal', 'v' => 'Pontos de extensão documentados. Nenhuma integração com ERP ou emissor fiscal vem pronta.'],
        ],
        'docs' => 'Documentação da API v1',
        'webhook_label' => 'Webhook, cabeçalho X-POS-Signature',
    ],

    'limites' => [
        'title' => 'O que ele não faz.',
        'text' => 'Melhor saber antes de abrir a conta.',
        'rows' => [
            ['k' => 'Nota fiscal', 'v' => 'Não emite NFC-e, SAT nem NF-e. O recibo é comprovante interno. Se você precisa de nota, use um emissor à parte.'],
            ['k' => 'Pix', 'v' => 'Gera o QR de um BR Code estático. Não confirma o pagamento sozinho: você confere no app do banco.'],
            ['k' => 'Impressora e gaveta', 'v' => 'O driver ESC/POS gera os comandos reais e tem testes automáticos, mas ainda não foi validado em impressora ou gaveta física. Teste no seu equipamento antes de depender dele.'],
            ['k' => 'Idioma do app', 'v' => 'A interface do sistema, depois do login, está em português do Brasil, em reais.'],
        ],
        'own_title' => 'Seus dados são seus',
        'own_text' => 'Importe produtos por CSV, exporte vendas e estoque em CSV ou PDF, baixe tudo em JSON, faça backup do banco e apague a conta quando quiser.',
    ],

    'demo' => [
        'title' => 'Venda de exemplo · toque e veja o total subir',
        'foot' => 'É assim que vender fica: um toque, o total responde.',
        'reset' => 'Zerar',
        'chips' => [
            ['id' => 1, 'name' => 'Café coado', 'price' => 'R$ 6,50'],
            ['id' => 6, 'name' => 'Pão de queijo', 'price' => 'R$ 7,00'],
            ['id' => 11, 'name' => 'Brigadeiro', 'price' => 'R$ 4,50'],
        ],
    ],

    'quick' => [
        'como' => 'Como funciona',
        'como_sub' => 'O que ele faz — em 4 linhas',
        'fechar' => 'Fechar o caixa',
        'fechar_sub' => 'Contagem com a diferença na tela',
        'estoque' => 'Estoque',
        'estoque_sub' => 'Baixa sozinho a cada venda',
        'planos' => 'Planos',
        'planos_sub' => 'Sem preço inventado',
    ],

    'como' => [
        'title' => 'Como funciona',
        'lines' => [
            ['key' => 'Cobra', 'text' => 'Pix, dinheiro e cartão na mesma venda, com troco na tela.', 'label' => 'Ver a venda'],
            ['key' => 'Emite', 'text' => 'Recibo térmico 58/80 mm, PDF A4 e link para o WhatsApp.', 'label' => 'Ver um recibo'],
            ['key' => 'Fecha', 'text' => 'Conta a gaveta e a diferença aparece na hora.', 'label' => 'Ver o fechamento'],
            ['key' => 'Estoque', 'text' => 'A venda baixa sozinha e ele avisa o que está acabando.', 'label' => 'Ver o estoque'],
        ],
    ],

    'cta' => [
        'title' => 'Abra o caixa hoje.',
        'lines' => [
            ['k' => 'Passo 1', 'v' => 'Crie a conta do dono'],
            ['k' => 'Passo 2', 'v' => 'Cadastre o primeiro produto'],
            ['k' => 'Passo 3', 'v' => 'Informe o fundo de troco'],
        ],
        'total_k' => 'Primeira venda',
        'total_v' => 'hoje',
        'note' => 'O guia de primeiros passos leva você de um passo ao outro.',
    ],

    'planos' => [
        'title' => 'Como contratar',
        'text' => 'O P.O.S. está em piloto. Não há preço público inventado aqui: o valor e o formato (uso próprio, implantação, ajuste) são combinados por consulta.',
        'primary' => 'Falar com o Edson',
        'secondary' => 'Testar a demonstração',
        'note' => 'Configuração de planos em site/config.json (sem preço publicado).',
    ],

    'footer' => [
        'text' => 'As telas desta página são capturas reais do sistema com dados de exemplo.',
        'license' => 'Código aberto, licença MIT.',
        'by' => 'por',
    ],
];
