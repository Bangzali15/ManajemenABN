<?php
// Sangat sederhana - hanya HTML
?>
<!DOCTYPE html>
<html>
<head>
    <title>Simple Test</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 50px; 
            background: #f0f0f0; 
        }
        .box { 
            background: white; 
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
            max-width: 600px;
            margin: 0 auto;
        }
        .success { 
            color: green; 
            font-size: 18px; 
            font-weight: bold; 
        }
        .btn {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            margin: 10px 5px;
        }
        .btn:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <div class="box">
        <h1>✅ Simple Test Page</h1>
        <p class="success">Halaman ini berhasil dimuat tanpa redirect!</p>
        
        <h2>Test Info:</h2>
        <ul>
            <li><strong>File:</strong> simple_test.php</li>
            <li><strong>Time:</strong> <?php echo date('Y-m-d H:i:s'); ?></li>
            <li><strong>Server:</strong> <?php echo $_SERVER['HTTP_HOST']; ?></li>
            <li><strong>Path:</strong> <?php echo $_SERVER['REQUEST_URI']; ?></li>
        </ul>
        
        <h2>Navigation:</h2>
        <a href="tambah_admin_test.php" class="btn">🧪 Test Tambah Admin</a>
        <a href="test_redirect.php" class="btn">🔍 Test Redirect</a>
        <a href="debug_session.php" class="btn">🐛 Debug Session</a>
        <a href="kelola_absensi_guru.php" class="btn">⬅️ Kembali</a>
        
        <h2>JavaScript Test:</h2>
        <button onclick="testAlert()" class="btn">🔔 Test Alert</button>
        <button onclick="testConsole()" class="btn">📝 Test Console</button>
        
        <div id="result" style="margin-top: 20px; padding: 10px; background: #e9ecef; border-radius: 5px; display: none;"></div>
    </div>

    <script>
        function testAlert() {
            alert('JavaScript berfungsi dengan baik!');
        }
        
        function testConsole() {
            console.log('Console test - halaman dimuat tanpa redirect');
            document.getElementById('result').style.display = 'block';
            document.getElementById('result').innerHTML = '<strong>✅ JavaScript Test:</strong> Console log berhasil. Cek browser console (F12).';
        }
        
        // Auto test saat halaman dimuat
        console.log('Simple test page loaded successfully at: ' + new Date());
        console.log('Current URL: ' + window.location.href);
        console.log('No redirect occurred!');
    </script>
</body>
</html>
