document.getElementById('registerForm')?.addEventListener('submit', function(e) {
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;
    
    if (username === '') {
        alert('Username is required.');
        e.preventDefault(); 
        return;
    }
    
    if (password.length < 8) {
        alert('Password must be at least 8 characters.');
        e.preventDefault(); 
        return;
    }
    
    if (password !== confirm) {
        alert('Passwords do not match.');
        e.preventDefault(); 
        return;
    }
    
    alert('Registration submitted successfully!');
});
