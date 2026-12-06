<?php
require_once 'php/auth.php';

$auth = new Auth();

// Se já estiver logado, redireciona para o dashboard apropriado
if($auth->isLoggedIn()) {
    $auth->redirectToProperDashboard();
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $senha = $_POST['senha'] ?? '';
    
    $result = $auth->login($email, $senha);
    
    if($result['success']) {
        // Login bem-sucedido, redireciona para o dashboard apropriado
        $auth->redirectToProperDashboard();
    } else {
        $error = $result['message'];
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SON EDU - Login</title>
    <link rel="stylesheet" href="css/main.css">
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(113, 243, 152, 1) 0%, hsla(115, 51%, 56%, 1.00) 100%);
        }
        .login-card {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 30px hsla(83, 92%, 67%, 0.20);
            width: 100%;
            max-width: 400px;
        }
        .login-logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-logo h1 {
            color: #667eea;
            margin: 0;
        }
        .login-logo span {
            color: #666;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: rgba(221, 248, 220, 1);
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e1e1;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        .form-group input:focus {
            outline: none;
            border-color: rgba(163, 236, 166, 1);
        }
        .btn-login {
            width: 100%;
            padding: 12px;
            background: rgba(217, 253, 202, 1);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn-login:hover {
            background: rgba(172, 216, 90, 1);
        }
        .error-message {
            background: #fee;
            color: #c33;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid #fcc;
        }
        .login-footer {
            text-align: center;
            margin-top: 20px;
            color: #666;
            font-size: 14px;
        }
        .user-type-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            font-size: 14px;
            color: #666;
        }
        .user-type-info h4 {
            margin: 0 0 10px 0;
            color: rgba(201, 255, 166, 1);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-logo">
                <h1>SON EDU</h1>
                <span>Sistema de Gestão Escolar</span>
            </div>
            
            <?php if($error): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required 
                           placeholder="seu@email.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="senha">Senha:</label>
                    <input type="password" id="senha" name="senha" required 
                           placeholder="Sua senha">
                </div>
                
                <button type="submit" class="btn-login">Entrar no Sistema</button>
            </form>
            <div class="login-footer">
                SON EDU &copy; 2025 - Sistema de Gestão Escolar
            </div>
        </div>
    </div>
</body>
</html>