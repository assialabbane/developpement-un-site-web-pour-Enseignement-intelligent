    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animation des messages de statut
            const statusMessages = document.querySelectorAll('.success, .error');
            statusMessages.forEach(message => {
                message.addEventListener('animationend', () => {
                    setTimeout(() => {
                        message.style.opacity = '0';
                        setTimeout(() => {
                            message.remove();
                        }, 300);
                    }, 3000);
                });
            });

            // Active le lien de navigation courant
            const currentPage = window.location.pathname.split('/').pop();
            document.querySelectorAll('.nav-link').forEach(link => {
                if (link.getAttribute('href').includes(currentPage)) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html> 