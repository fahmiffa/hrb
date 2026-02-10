<div class="min-h-screen bg-gray-100 flex flex-col items-center justify-center p-4"
    x-data="qrModule({
        initialToken: @js($token),
        refreshSeconds: @js($refreshTime)
    })">

    <div class="bg-white p-8 rounded-3xl shadow-2xl flex flex-col items-center max-w-sm w-full border border-gray-100">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-black text-gray-800 tracking-tight">SCAN ME</h1>
            <p class="text-sm text-gray-400 font-medium">Absensi Kehadiran Karyawan</p>
        </div>

        <div class="relative bg-gray-50 p-4 rounded-2xl mb-6 shadow-inner">
            <div id="qrcode" class="p-2 bg-white rounded-lg shadow-sm"></div>

            <div class="absolute -top-2 -right-2 h-8 w-8 bg-indigo-600 rounded-full flex items-center justify-center border-4 border-white shadow-lg">
                <span x-text="countdown + 's'" class="text-[10px] font-black text-white"></span>
            </div>
        </div>

        <div class="text-center">
            <p class="text-[10px] text-gray-300 uppercase font-black tracking-[0.2em] mb-2">Security Token</p>
            <div class="bg-gray-100 px-4 py-2 rounded-full">
                <code x-text="currentToken" class="text-[11px] text-gray-500 font-mono break-all line-clamp-1"></code>
            </div>
        </div>

        <div class="mt-8 flex items-center gap-2 text-indigo-600 bg-indigo-50 px-4 py-2 rounded-xl text-xs font-bold animate-pulse">
            <div class="h-2 w-2 bg-indigo-600 rounded-full"></div>
            Auto Refreshing...
        </div>
    </div>

    <div class="mt-8 text-center text-gray-400">
        <p class="text-sm font-medium">Arahkan kamera scanner ke QR Code diatas.</p>
        <p class="text-[10px] uppercase font-black tracking-widest mt-4">Powered by HRB System</p>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <script>
        function qrModule(config) {
            return {
                currentToken: config.initialToken,
                countdown: config.refreshSeconds,
                refreshSeconds: config.refreshSeconds,
                qrInstance: null,

                init() {
                    const el = document.getElementById("qrcode");
                    this.qrInstance = new QRCode(el, {
                        text: this.currentToken,
                        width: 256,
                        height: 256,
                        colorDark: "#1f2937",
                        colorLight: "#ffffff",
                        correctLevel: QRCode.CorrectLevel.H
                    });

                    this.startTimer();

                    // Watch for Livewire token updates
                    this.$watch('$wire.token', (newToken) => {
                        this.currentToken = newToken;
                        this.qrInstance.clear();
                        this.qrInstance.makeCode(newToken);
                        this.countdown = this.refreshSeconds;
                    });
                },

                startTimer() {
                    setInterval(() => {
                        this.countdown--;
                        if (this.countdown <= 0) {
                            // Request new token from Livewire
                            this.$wire.generateToken();
                        }
                    }, 1000);
                }
            }
        }
    </script>
</div>