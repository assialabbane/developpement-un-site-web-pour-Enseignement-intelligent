    </main>
    <!-- Footer -->
    <footer>
        <div class="footer-container">
            <p>&copy; <?php echo date('Y'); ?> Culture Digitale. Tous droits réservés.</p>
            <ul class="footer-links">
                <li><a href="contact.php">Contact</a></li>
                <li><a href="mentions-legales.php">Mentions légales</a></li>
                <li><a href="politique-confidentialite.php">Politique de confidentialité</a></li>
            </ul>
        </div>
    </footer>

    <!-- Chatbot -->
    <div class="chatbot-container">
        <div class="chatbot-toggle">
            <div class="chatbot-icon"><i class="fas fa-comment-dots"></i></div>
        </div>
        <div class="chatbot-window" id="chatbot-window">
            <div class="chatbot-header">
                <img src="images/bot.png" alt="Bot" class="bot-avatar">
                <div class="chatbot-title">Assistant CultureDigitale</div>
                <div class="chatbot-close">✕</div>
            </div>
            <div class="chatbot-messages" id="chatbot-messages">
                <div class="bot-message">
                    Bonjour ! Je suis l'assistant de CultureDigitale. Comment puis-je vous aider aujourd'hui ?
                </div>
            </div>
            <div class="chatbot-input-container">
                <input type="text" id="chatbot-input" placeholder="Posez votre question..." />
                <button id="chatbot-send">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="static/chatbot.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleBtn = document.querySelector('.chatbot-toggle');
            const chatbotWindow = document.getElementById('chatbot-window');
            const closeBtn = document.querySelector('.chatbot-close');

            toggleBtn.addEventListener('click', () => {
                chatbotWindow.classList.toggle('active');
            });

            closeBtn.addEventListener('click', () => {
                chatbotWindow.classList.remove('active');
            });

            // Nouveau code pour le dropdown du profil
            const profileDropdown = document.querySelector('.profile-dropdown');
            const profileLink = document.querySelector('.profile-link');

            // Gérer le clic sur le lien du profil
            profileLink.addEventListener('click', (e) => {
                e.preventDefault();
                profileDropdown.classList.toggle('active');
            });

            // Fermer le dropdown quand on clique ailleurs sur la page
            document.addEventListener('click', (e) => {
                if (!profileDropdown.contains(e.target)) {
                    profileDropdown.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html> 