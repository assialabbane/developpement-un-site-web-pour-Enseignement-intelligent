// Version améliorée de chatbot.js
document.addEventListener('DOMContentLoaded', function() {

    // Éléments du chatbot
    const chatbotToggle = document.querySelector('.chatbot-toggle');
    const chatbotWindow = document.getElementById('chatbot-window');
    const chatbotClose = document.querySelector('.chatbot-close');
    const chatbotMessages = document.getElementById('chatbot-messages');
    const chatbotInput = document.getElementById('chatbot-input');
    const chatbotSend = document.getElementById('chatbot-send');

    // Vérifier si les éléments existent
    console.log('Toggle button exists:', !!chatbotToggle);
    console.log('Chatbot window exists:', !!chatbotWindow);

    // Ouvrir/fermer la fenêtre du chatbot
    if (chatbotToggle && chatbotWindow) {
        chatbotToggle.addEventListener('click', function() {
            console.log('Toggle clicked, toggling active class');
            chatbotWindow.classList.toggle('active');
            // Force l'affichage si la classe seule ne fonctionne pas
            if (chatbotWindow.classList.contains('active')) {
                chatbotWindow.style.display = 'flex';
            } else {
                chatbotWindow.style.display = 'none';
            }
        });
    }

    if (chatbotClose && chatbotWindow) {
        chatbotClose.addEventListener('click', function() {
            console.log('Close clicked');
            chatbotWindow.classList.remove('active');
            chatbotWindow.style.display = 'none';
        });
    }

    // Envoi de messages
    if (chatbotSend) {
        chatbotSend.addEventListener('click', sendMessage);
    }
    
    if (chatbotInput) {
        chatbotInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                sendMessage();
            }
        });
    }

    // Fonction pour envoyer un message
    function sendMessage() {
        if (!chatbotInput || !chatbotMessages) return;
        
        const message = chatbotInput.value.trim();
        if (message === '') return;

        addMessage(message, 'user');
        chatbotInput.value = '';

        // Afficher indicateur de chargement
        const loadingElement = document.createElement('div');
        loadingElement.classList.add('bot-message', 'loading');
        loadingElement.textContent = "...";
        chatbotMessages.appendChild(loadingElement);
        chatbotMessages.scrollTop = chatbotMessages.scrollHeight;

        // Appeler le proxy Rasa
        connectToRasa(message).then(() => {
            // Supprimer l'indicateur de chargement
            if (chatbotMessages.contains(loadingElement)) {
                chatbotMessages.removeChild(loadingElement);
            }
        });
    }

    // Ajouter un message à la conversation
    function addMessage(message, sender) {
        if (!chatbotMessages) return;
        
        const messageElement = document.createElement('div');
        messageElement.classList.add(sender + '-message');
        messageElement.textContent = message;

        chatbotMessages.appendChild(messageElement);
        chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
    }

    // Connexion à Rasa via le proxy PHP
    async function connectToRasa(message) {
        let sessionId = localStorage.getItem('rasa_session_id');
        if (!sessionId) {
            sessionId = Math.random().toString(36).substring(2, 15);
            localStorage.setItem('rasa_session_id', sessionId);
        }

        const requestData = {
            message: message,
            sessionId: sessionId
        };

        try {
            // Utiliser une réponse temporaire si le serveur n'est pas disponible en développement
            let data;
            try {
                const response = await fetch('rasa-proxy.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(requestData)
                });
                
                data = await response.json();
            } catch (fetchError) {
                console.warn('Erreur de connexion au serveur Rasa, utilisation d\'une réponse de secours', fetchError);
                // Réponse de secours pour le développement
                data = {
                    reply: "Je suis en mode hors ligne actuellement. Le service Rasa n'est pas disponible."
                };
            }
            
            if (data && data.reply) {
                addMessage(data.reply, 'bot');
            } else if (data && data.error) {
                addMessage("Erreur: " + data.error, 'bot');
            } else {
                addMessage("Je suis désolé, je n'ai pas pu traiter votre demande.", 'bot');
            }
        } catch (error) {
            console.error('Erreur avec Rasa:', error);
            addMessage("Erreur technique. Veuillez réessayer plus tard.", 'bot');
        }
    }

    // Initialisation: s'assurer que la fenêtre du chatbot est fermée au démarrage
    if (chatbotWindow) {
        chatbotWindow.classList.remove('active');
        chatbotWindow.style.display = 'none';
    }
});