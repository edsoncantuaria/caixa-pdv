export const cameraActions = {
    async startCamera() {
        if (!this.cameraSupported) {
            this.errorMsg = 'Este navegador não oferece leitura nativa por câmera. Use o leitor USB ou a busca.';
            return;
        }

        try {
            this.cameraOpen = true;
            this.cameraStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            await this.$nextTick();

            const video = this.$refs.cameraVideo;
            video.srcObject = this.cameraStream;
            await video.play();

            const detector = new window.BarcodeDetector({
                formats: ['ean_13', 'ean_8', 'code_128', 'qr_code', 'upc_a'],
            });
            requestAnimationFrame(() => this.detectBarcodeFrame(detector, video));
        } catch {
            this.cameraOpen = false;
            this.errorMsg = 'Permissão de câmera negada ou câmera indisponível.';
        }
    },

    async detectBarcodeFrame(detector, video) {
        if (!this.cameraOpen) return;

        try {
            const codes = await detector.detect(video);
            if (codes.length > 0 && codes[0].rawValue) {
                this.scanCode(codes[0].rawValue);
                this.stopCamera();
                return;
            }
        } catch {
            // Quadro sem código legível: continua tentando.
        }

        requestAnimationFrame(() => this.detectBarcodeFrame(detector, video));
    },

    stopCamera() {
        this.cameraOpen = false;
        if (this.cameraStream) {
            this.cameraStream.getTracks().forEach((track) => track.stop());
            this.cameraStream = null;
        }
    },
};
