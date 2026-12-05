<div x-data="chatbotAI()" x-init="initChat()" class="fixed bottom-6 right-6 z-[100] flex flex-col items-end gap-2">
    
    <div 
        x-show="openChat" 
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-10 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-10 scale-95"
        class="bg-white w-[320px] sm:w-[360px] h-[500px] max-h-[85vh] rounded-[2rem] shadow-2xl shadow-slate-300/50 border border-slate-100 flex flex-col overflow-hidden origin-bottom-right"
        style="display: none;"
    >
        <div class="bg-gradient-to-r from-[#C1121F] to-[#9D0208] p-4 flex items-center justify-between text-white shadow-sm z-10">
            <div class="flex items-center gap-3">
                <div class="relative">
                    <div class="w-10 h-10 bg-white/20 rounded-full flex items-center justify-center backdrop-blur-sm">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h.01M15 12h.01M19 8H5a2 2 0 00-2 2v6a2 2 0 002 2h14a2 2 0 002-2v-6a2 2 0 00-2-2zM12 4v4m-4-4h8"></path></svg>
                    </div>
                    <span class="absolute bottom-0 right-0 w-3 h-3 bg-green-400 border-2 border-[#9D0208] rounded-full"></span>
                </div>
                <div>
                    <h3 class="font-black text-[15px] tracking-wide">RedCherry AI</h3>
                    <p class="text-[11px] font-medium opacity-80">Trợ lý thời trang số</p>
                </div>
            </div>
            <button @click="openChat = false" class="text-white/80 hover:text-white hover:rotate-90 transition-all p-1">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <div x-ref="chatBody" class="flex-1 bg-slate-50 p-4 overflow-y-auto flex flex-col gap-4 hide-scroll">
            <template x-for="(msg, index) in messages" :key="index">
                <div>
                    <template x-if="msg.sender === 'ai'">
                        <div class="flex gap-2 justify-start animate-fade-in">
                            <div class="w-8 h-8 rounded-full bg-[#C1121F] flex items-center justify-center text-white shrink-0 shadow-sm mt-auto">
                                <span class="text-[10px] font-black">AI</span>
                            </div>
                            <div class="bg-white p-3 rounded-2xl rounded-tl-none shadow-sm border border-slate-100 text-sm text-slate-700 max-w-[85%] leading-relaxed whitespace-pre-line" x-text="msg.text"></div>
                        </div>
                    </template>

                    <template x-if="msg.sender === 'user'">
                        <div class="flex gap-2 justify-end pt-2">
                            <div class="bg-slate-900 p-3 rounded-2xl rounded-tr-none shadow-sm text-sm text-white max-w-[85%] leading-relaxed" x-text="msg.text"></div>
                        </div>
                    </template>
                </div>
            </template>

        <div
            x-show="isLoading"
            x-cloak
            class="flex gap-2 justify-start items-center text-xs text-slate-400"
        >
            <span class="w-2 h-2 bg-[#C1121F] rounded-full animate-bounce"></span>
            <span class="w-2 h-2 bg-[#C1121F] rounded-full animate-bounce [animation-delay:0.2s]"></span>
            <span class="w-2 h-2 bg-[#C1121F] rounded-full animate-bounce [animation-delay:0.4s]"></span>
        </div>
    </div>

<div class="p-3 bg-white border-t border-slate-100 flex gap-2 items-end z-10">
    <textarea 
        rows="1" 
        x-model="userInput"
        @keydown.enter.prevent="sendMessage()"
        placeholder="Nhập câu hỏi của bạn..." 
        class="w-full bg-slate-100 text-sm text-slate-800 rounded-2xl px-4 py-3 outline-none focus:ring-1 focus:ring-[#C1121F] resize-none overflow-hidden max-h-[100px]"
    ></textarea>
    <button 
        @click="sendMessage()"
        class="w-11 h-11 shrink-0 bg-[#C1121F] text-white rounded-full flex items-center justify-center hover:bg-red-800 transition-colors shadow-sm"
    >
        <svg class="w-5 h-5 -ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
    </button>
</div>
    </div>

    <div class="relative flex items-center gap-3">
        
        <div 
            x-show="suggestionVisible && !openChat"
            x-transition:enter="transition ease-out duration-500 delay-100"
            x-transition:enter-start="opacity-0 translate-x-4 scale-95"
            x-transition:enter-end="opacity-100 translate-x-0 scale-100"
            x-transition:leave="transition ease-in duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="relative mb-0 hidden sm:block cursor-pointer group/msg z-20" 
            @click="openChat = true; suggestionVisible = false"
        >
            <div class="bg-white text-slate-800 text-[13px] font-bold px-4 py-3 rounded-2xl rounded-br-sm shadow-lg border border-slate-100 z-10 min-w-[50px] group-hover/msg:border-[#C1121F] group-hover/msg:text-[#C1121F] transition-colors">
                <span x-text="displayText" class="whitespace-nowrap"></span>
                <span class="inline-block w-[1.5px] h-3.5 bg-[#C1121F] animate-pulse ml-0.5" x-show="displayText.length < allSuggestions[currentSuggIndex].length"></span>
            </div>
            <div class="absolute -right-1 bottom-1 w-2.5 h-2.5 bg-white rotate-45 border-r border-b border-slate-100 group-hover/msg:border-[#C1121F] transition-colors"></div>
        </div>

        <div class="relative group cursor-pointer" @click="openChat = !openChat; suggestionVisible = false; clearInterval(typewriterInterval)">
            <div x-show="!openChat" class="absolute inset-0 rounded-full bg-red-500 animate-ping opacity-60 group-hover:animate-none group-hover:scale-110 transition-all duration-300"></div>
            <div x-show="!openChat" class="absolute -inset-2 rounded-full border border-red-500/30 group-hover:border-transparent transition-colors"></div>

            <button class="relative w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-gradient-to-tr from-[#C1121F] to-[#9D0208] text-white flex flex-col items-center justify-center shadow-xl shadow-red-500/30 transition-all duration-300 z-50 group-hover:shadow-red-500/50">
                <div x-show="!openChat" class="flex flex-col items-center justify-center group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-6 h-6 sm:w-7 sm:h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h.01M15 12h.01M19 8H5a2 2 0 00-2 2v6a2 2 0 002 2h14a2 2 0 002-2v-6a2 2 0 00-2-2zM12 4v4m-4-4h8"></path>
                    </svg>
                    <span class="text-[8px] sm:text-[9px] font-black uppercase tracking-widest mt-0.5">RC AI</span>
                </div>
                <svg x-show="openChat" style="display: none;" class="w-8 h-8 group-hover:rotate-90 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
    </div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('chatbotAI', () => ({
            openChat: false,
            suggestionVisible: false,
            allSuggestions: [
                'Chào bạn! Tôi có thể giúp gì cho bạn? ✨', 
                'Bạn cần tìm trang phục gì nhỉ? 🍒', 
                'Có món đồ nào bạn đang phân vân không?'
            ],
            currentSuggIndex: 0,
            displayText: '',
            typewriterInterval: null,

            // Thêm các state quản lý tin nhắn
            userInput: '',
            isLoading: false,
            messages: [
                { sender: 'ai', text: 'Chào bạn! Mình là trợ lý AI của RedCherry. Bạn đang tìm món đồ nào không? ✨' }
            ],

            initChat() {
                setTimeout(() => {
                    if(!this.openChat) {
                        this.suggestionVisible = true;
                        this.startTypewriter();
                    }
                }, 3000); 
            },

            startTypewriter() {
                let fullText = this.allSuggestions[this.currentSuggIndex];
                let i = 0;
                clearInterval(this.typewriterInterval);
                
                this.typewriterInterval = setInterval(() => {
                    this.displayText = fullText.substring(0, i);
                    i++;
                    if (i > fullText.length) {
                        clearInterval(this.typewriterInterval);
                        setTimeout(() => {
                            if(!this.openChat) {
                                this.currentSuggIndex = (this.currentSuggIndex + 1) % this.allSuggestions.length;
                                this.startTypewriter();
                            }
                        }, 3000);
                    }
                }, 50);
            },

            // Hàm gửi tin nhắn lên Laravel Backend
          async sendMessage() {
            if (!this.userInput.trim() || this.isLoading) return;

            const userText = this.userInput;

            this.messages.push({
                sender: 'user',
                text: userText
            });

            this.userInput = '';
            this.isLoading = true;
            this.scrollToBottom();

            try {

                const response = await fetch('/api/chatbot', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document
                            .querySelector('meta[name="csrf-token"]')
                            ?.getAttribute('content')
                    },
                    body: JSON.stringify({
                        message: userText,
                        history: this.messages
                    })
                });

                const data = await response.json();

                console.log("BOT DATA:", data);

                if (data.success) {

                    this.messages.push({
                        sender: 'ai',
                        text: data.reply
                    });

                    if (data.debug_error) {
                        console.warn(
                            'Chatbot Fallback Mode:',
                            data.debug_error
                        );
                    }

                } else {

                    this.messages.push({
                        sender: 'ai',
                        text: 'Hệ thống bận một chút, bạn thử lại câu hỏi nhé! 🍒'
                    });

                    console.error(
                        'Chatbot API Error:',
                        data.error || 'Unknown error'
                    );
                }

            } catch (error) {

                this.messages.push({
                    sender: 'ai',
                    text: 'Hệ thống bận một chút, bạn thử lại câu hỏi nhé! 🍒'
                });

                console.error(
                    'Chatbot Request Failed:',
                    error
                );

            } finally {

                console.log("DONE LOADING");

                this.isLoading = false;

                this.scrollToBottom();
            }
        },
            scrollToBottom() {
                this.$nextTick(() => {
                    const chatBody = this.$refs.chatBody;
                    chatBody.scrollTop = chatBody.scrollHeight; 

                });
            }
        }));
    });
</script>
