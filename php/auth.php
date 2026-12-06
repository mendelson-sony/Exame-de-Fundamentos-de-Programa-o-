<?php
session_start();
require_once __DIR__ . '/../connection/connection.php';

class Auth {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function login($email, $senha) {
        $stmt = $this->db->prepare("SELECT * FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($user && password_verify($senha, $user['senha'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nome'] = $user['nome'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_nivel'] = $user['nivel_acesso'];
            $_SESSION['user_turma_id'] = $user['turma_id'];
            $_SESSION['user_codigo'] = $user['codigo_estudante'];
            
            return [
                'success' => true,
                'nivel_acesso' => $user['nivel_acesso'],
                'nome' => $user['nome']
            ];
        }
        return [
            'success' => false,
            'message' => 'Email ou senha incorretos'
        ];
    }
    
    public function logout() {
        session_destroy();
        header('Location: ../login.php');
        exit;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function getUserNivel() {
        return $_SESSION['user_nivel'] ?? 0;
    }
    
    public function getUserTurmaId() {
        return $_SESSION['user_turma_id'] ?? null;
    }
    
    public function getUserNome() {
        return $_SESSION['user_nome'] ?? '';
    }
    
    public function getRedirectUrl() {
        $nivel = $this->getUserNivel();
        
        switch($nivel) {
            case 1: 
                return 'estudante.php';
            case 2: 
                return 'professor.php';
            case 3: 
                return 'admin.php';
            default:
                return 'Dashboard.php';
        }
    }
    
    public function requireAuth() {
        if(!$this->isLoggedIn()) {
            header('Location: ../Login.php');
            exit;
        }
    }
    
    public function requireNivel($nivel_requerido) {
        $this->requireAuth();
        if($this->getUserNivel() < $nivel_requerido) {
            
            $redirect_url = $this->getRedirectUrl();
            header("Location: ../$redirect_url");
            exit;
        }
    }
    
    public function redirectToProperDashboard() {
        if($this->isLoggedIn()) {
            $redirect_url = $this->getRedirectUrl();
            header("Location: ../$redirect_url");
            exit;
        }
    }
}


if(isset($_GET['logout'])) {
    $auth = new Auth();
    $auth->logout();
}
?>