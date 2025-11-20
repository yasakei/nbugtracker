            <footer class="mt-12 border-t border-slate-800 pt-6 text-center text-sm text-slate-500">
                <p>&copy; <?php echo date('Y'); ?> Neutron Bug Tracker. Built for the community.</p>
            </footer>
        </main>
    </div>
</div>

<script>
    function showAlert(message, type = 'success') {
        const alertDiv = document.createElement('div');
        const bgColor = type === 'success' ? 'bg-lime-500 text-slate-900' : 'bg-red-500 text-white';
        alertDiv.className = `fixed top-4 right-4 px-6 py-3 rounded-lg shadow-lg z-50 ${bgColor} font-medium transform transition-all duration-300`;
        alertDiv.textContent = message;
        document.body.appendChild(alertDiv);
        
        setTimeout(() => {
            alertDiv.style.opacity = '0';
            setTimeout(() => alertDiv.remove(), 300);
        }, 3000);
    }
</script>
</body>
</html>