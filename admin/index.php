<?php
session_start();

// Jika sudah login, langsung alihkan ke dashboard
if (isset($_SESSION['admin_loggedin']) && $_SESSION['admin_loggedin'] === true) {
    header("location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Shanti Nareswari</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/png" href="http://shantinareswari.id/uploads/logo.png">
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">

    <div class="bg-white p-8 rounded-lg shadow-lg max-w-md w-full">
        <div class="text-center mb-6">
            <img src="http://shantinareswari.id/uploads/logo.png" alt="Logo Shanti Nareswari" class="h-20 mx-auto mb-4 object-contain">
            <h1 class="text-2xl font-bold text-blue-900">Login Administrator</h1>
            <p class="text-gray-500 text-sm">Shanti Nareswari Admin Panel</p>
        </div>

        <?php if (isset($_GET['error'])) { ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($_GET['error']); ?></span>
            </div>
        <?php } ?>

        <form action="login.php" method="POST">
            <div class="mb-4">
                <label for="username" class="block text-gray-700 text-sm font-bold mb-2">Username</label>
                <input type="text" id="username" name="username" required 
                    class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-900"
                    placeholder="Masukkan username">
            </div>
            <div class="mb-6">
                <label for="password" class="block text-gray-700 text-sm font-bold mb-2">Password</label>
                <input type="password" id="password" name="password" required 
                    class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 mb-3 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-900"
                    placeholder="Masukkan password">
            </div>
            <div class="flex items-center justify-between">
                <button type="submit" 
                    class="w-full bg-blue-900 hover:bg-blue-800 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline transition duration-300">
                    Masuk
                </button>
            </div>
        </form>
        
        <div class="mt-4 text-center">
            <a href="../index.php" class="text-xs text-gray-500 hover:text-blue-900">← Kembali ke Website Utama</a>
        </div>
    </div>

</body>
</html>