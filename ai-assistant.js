document.addEventListener("DOMContentLoaded", function () {
    if (typeof lucide !== "undefined") lucide.createIcons();

    // ============================================
    // VARIABLES
    // ============================================
    let chatStarted = false;
    let selectedFile = null;
    let previewURL = null;

    const chatInterface = document.getElementById("chat-interface");
    const chatInput = document.getElementById("chat-input");
    const attachButton = document.getElementById("attach-button");
    const attachmentInput = document.getElementById("attachment-input");
    const attachmentPreview = document.getElementById("attachment-preview");
    const attachmentImage = document.getElementById("attachment-image-preview");
    const attachmentFileInfo = document.getElementById("attachment-file-info");
    const removeAttachment = document.getElementById("remove-attachment");
    const voiceButton = document.getElementById("voice-button");
    const voiceStatus = document.getElementById("voice-status");

    // ============================================
    // UI RENDERING
    // ============================================
    function initializeChat() {
        if (chatStarted) return;
        chatInterface.innerHTML = `<div id="chat-log" style="display:flex; flex-direction:column; gap:16px; margin-bottom:20px;"></div>`;
        chatStarted = true;
    }

    function scrollToChat() {
        const chatLog = document.getElementById("chat-log");
        if (chatLog) chatLog.scrollIntoView({ behavior: "smooth", block: "end" });
    }

    function displayUserMessage(question, file) {
        const chatLog = document.getElementById("chat-log");
        const wrapper = document.createElement("div");
        wrapper.style.cssText = `display:flex; justify-content:flex-end;`;
        
        const box = document.createElement("div");
        box.style.cssText = `background:#7c3aed; color:white; padding:12px 18px; border-radius:16px 16px 0 16px; max-width:75%; font-size:0.95rem; line-height:1.5; overflow-wrap:anywhere;`;
        
        const text = document.createElement("div");
        text.textContent = question || "Please check my attachment.";
        box.appendChild(text);

        if (file && file.type.startsWith("image/")) {
            const img = document.createElement("img");
            img.src = URL.createObjectURL(file);
            img.style.cssText = `display:block; width:180px; max-width:100%; margin-top:10px; border-radius:10px;`;
            box.appendChild(img);
        }
        wrapper.appendChild(box);
        chatLog.appendChild(wrapper);
        scrollToChat();
    }

    function displayAIMessage(response, saveToDb = true) {
        const chatLog = document.getElementById("chat-log");
        const wrapper = document.createElement("div");
        wrapper.style.cssText = `display:flex; gap:12px; align-items:flex-start;`;
        
        const icon = document.createElement("div");
        icon.style.cssText = `width:32px; height:32px; background:#f3e8ff; color:#7c3aed; border-radius:50%; display:flex; align-items:center; justify-content:center; flex-shrink:0;`;
        icon.innerHTML = '<i data-lucide="sparkles" size="16"></i>';
        
        const msg = document.createElement("div");
        msg.style.cssText = `background:white; border:1px solid #e5e7eb; padding:12px 18px; border-radius:0 16px 16px 16px; max-width:75%; font-size:0.95rem; color:#111827; line-height:1.5;`;
        msg.innerHTML = response; 
        
        wrapper.appendChild(icon);
        wrapper.appendChild(msg);
        chatLog.appendChild(wrapper);
        
        // ⬇️ SAVE AI MESSAGE HERE (Fixed!)
        if (saveToDb) {
            const aiData = new FormData();
            aiData.append('role', 'ai');
            aiData.append('message', response);
            fetch('save_chat.php', { method: 'POST', body: aiData });
        }

        if (typeof lucide !== "undefined") lucide.createIcons();
        scrollToChat();
    }

    // ============================================
    // LOAD PREVIOUS CHAT HISTORY (Must be inside DOMContentLoaded)
    // ============================================
    if (typeof savedChatHistory !== 'undefined' && savedChatHistory.length > 0) {
        initializeChat();
        const chatLog = document.getElementById("chat-log");
        
        savedChatHistory.forEach(chat => {
            if (chat.role === 'user') {
                // Load user message (without saving to DB again)
                const wrapper = document.createElement("div");
                wrapper.style.cssText = "display:flex; justify-content:flex-end;";
                const box = document.createElement("div");
                box.style.cssText = "background:#7c3aed; color:white; padding:12px 18px; border-radius:16px 16px 0 16px; max-width:75%; font-size:0.95rem; line-height:1.5;";
                box.textContent = chat.message;
                wrapper.appendChild(box);
                chatLog.appendChild(wrapper);
            } else {
                // Load AI message (with saveToDb = false so we don't duplicate it)
                displayAIMessage(chat.message, false);
            }
        });
        scrollToChat();
    }

    // ============================================
    // MAIN AI LOGIC
    // ============================================
    function askAI(question, file = null) {
        if (!question && !file) return;
        initializeChat();
        displayUserMessage(question, file);

        // Save user message to DB
        const userData = new FormData();
        userData.append('role', 'user');
        userData.append('message', question || "Sent an attachment.");
        fetch('save_chat.php', { method: 'POST', body: userData });

        if (file && file.type.startsWith("image/")) {
            displayAIMessage("Scanning your receipt... This takes a few seconds.");
            
            Tesseract.recognize(file, 'eng').then(({ data: { text } }) => {
                const totalMatch = text.match(/(?:total|amount due)[\s\S]*?(\d+\.\d{2})/i);
                let amount = 0;
                
                if (totalMatch && totalMatch[1]) {
                    amount = parseFloat(totalMatch[1]);
                } else {
                    const matches = text.match(/\d+\.\d{2}/g);
                    if (matches) {
                        const nums = matches.map(n => parseFloat(n)).filter(n => n < 1000 && n > 0);
                        if (nums.length > 0) amount = nums[0];
                    }
                }

                if (amount > 0) {
                    saveScannedExpense(amount);
                } else {
                    displayAIMessage("I read the image, but I couldn't find a clear total amount.");
                }
            }).catch(() => {
                displayAIMessage("Sorry, I had trouble analyzing that image.");
            });

        } else {
            const formData = new FormData();
            formData.append('question', question);
            fetch('gio_api.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => displayAIMessage(data.reply))
                .catch(() => displayAIMessage("Sorry, I am having trouble connecting right now."));
        }
    }

    function saveScannedExpense(amount) {
        const formData = new FormData();
        formData.append('amount', amount);
        
        fetch('process_receipt.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => displayAIMessage(data.message))
            .catch(() => displayAIMessage("I found ₱" + amount + ", but failed to save it."));
    }

    window.askAI = askAI;

    // ============================================
    // FORM SUBMISSION & RESET
    // ============================================
    window.handleFormSubmit = function (event) {
        event.preventDefault();
        const q = chatInput.value.trim();
        if (!q && !selectedFile) return;
        
        askAI(q, selectedFile);
        chatInput.value = "";
        clearAttachment();
    };

    window.resetChat = function () { 
        window.location.href = 'ai-assistant.php?new=1';
    };

    // ============================================
    // ATTACHMENTS
    // ============================================
    function clearAttachment() {
        selectedFile = null;
        attachmentInput.value = "";
        attachmentImage.src = "";
        attachmentImage.style.display = "none";
        attachmentFileInfo.textContent = "";
        attachmentPreview.style.display = "none";
        if (previewURL) { URL.revokeObjectURL(previewURL); previewURL = null; }
    }

    if (attachButton && attachmentInput) {
        attachButton.addEventListener("click", () => attachmentInput.click());
        attachmentInput.addEventListener("change", function() {
            const file = this.files[0];
            if (!file) return;
            
            selectedFile = file;
            attachmentPreview.style.display = "flex";
            attachmentFileInfo.textContent = file.name;
            
            if (file.type.startsWith("image/")) {
                previewURL = URL.createObjectURL(file);
                attachmentImage.src = previewURL;
                attachmentImage.style.display = "block";
            }
        });
    }
    if (removeAttachment) removeAttachment.addEventListener("click", clearAttachment);

    // ============================================
    // VOICE INPUT
    // ============================================
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (SpeechRecognition && voiceButton) {
        const recognition = new SpeechRecognition();
        recognition.lang = "en-PH";
        recognition.continuous = false;
        recognition.interimResults = true;
        let isRecording = false;

        recognition.onstart = function () {
            isRecording = true;
            voiceButton.classList.add("recording");
            voiceButton.innerHTML = '<i data-lucide="mic-off"></i>';
            voiceStatus.textContent = "Listening...";
            if (typeof lucide !== "undefined") lucide.createIcons();
        };

        recognition.onresult = function (event) {
            let transcript = "";
            for (let i = 0; i < event.results.length; i++) transcript += event.results[i][0].transcript;
            chatInput.value = transcript;
        };

        recognition.onerror = function (event) {
            voiceStatus.textContent = event.error === "not-allowed" ? "Permission denied." : "Error: " + event.error;
            isRecording = false;
            voiceButton.classList.remove("recording");
            voiceButton.innerHTML = '<i data-lucide="mic"></i>';
            if (typeof lucide !== "undefined") lucide.createIcons();
        };

        recognition.onend = function () {
            isRecording = false;
            voiceButton.classList.remove("recording");
            voiceButton.innerHTML = '<i data-lucide="mic"></i>';
            if (voiceStatus.textContent === "Listening...") voiceStatus.textContent = "Voice captured. Press Send.";
            if (typeof lucide !== "undefined") lucide.createIcons();
        };

        voiceButton.addEventListener("click", function () {
            if (isRecording) {
                recognition.stop();
            } else {
                voiceStatus.textContent = "";
                try { recognition.start(); } catch (e) {}
            }
        });
    }

    // ============================================
    // HISTORY DRAWER LOGIC
    // ============================================
    window.toggleHistoryDrawer = function() {
        const drawer = document.getElementById('historyDrawer');
        if (drawer.style.right === '0px') {
            drawer.style.right = '-350px';
        } else {
            drawer.style.right = '0px';
            loadHistoryList();
        }
    };

    function loadHistoryList() {
        const list = document.getElementById('historyList');
        list.innerHTML = '<p style="text-align:center; color:#9ca3af; font-size:0.85rem;">Loading...</p>';

        fetch('get_conversations.php')
            .then(res => res.json())
            .then(data => {
                list.innerHTML = '';
                if (data.length === 0) {
                    list.innerHTML = '<p style="text-align:center; color:#9ca3af; font-size:0.85rem; padding: 20px;">No past conversations yet.</p>';
                    return;
                }

                data.forEach(conv => {
                    const item = document.createElement('a');
                    item.href = `ai-assistant.php?conversation_id=${conv.id}`;
                    
                    const activeStyle = conv.is_active ? 'background: #f3e8ff; border-left: 4px solid #7c3aed;' : '';
                    item.style.cssText = `display: block; text-decoration: none; color: inherit; padding: 12px; border-bottom: 1px solid #f3f4f6; cursor: pointer; border-radius: 8px; transition: 0.2s; ${activeStyle}`;
                    
                    item.onmouseover = () => { if(!conv.is_active) item.style.background = '#f9fafb'; };
                    item.onmouseout = () => { if(!conv.is_active) item.style.background = 'transparent'; };

                    item.innerHTML = `
                        <div style="font-size: 0.85rem; color: #111827; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${conv.title}</div>
                        <div style="font-size: 0.7rem; color: #6b7280; margin-top: 4px;">${conv.date}</div>
                    `;

                    list.appendChild(item);
                });
                if (typeof lucide !== "undefined") lucide.createIcons();
            })
            .catch(err => {
                list.innerHTML = '<p style="text-align:center; color:#ef4444; font-size:0.85rem;">Failed to load history.</p>';
            });
    }
});

// ============================================
// BACKGROUND TASKS (Bills & Reports)
// ============================================
document.addEventListener("DOMContentLoaded", function() {
    fetch('generate_reports.php').catch(() => {});
    fetch('check_bills.php').catch(() => {});
    
    if (typeof refreshUnreadCount === 'function') {
        refreshUnreadCount();
    }
});