<?php
require_once 'php/auth.php';
$auth = new Auth();
$auth->requireAuth();

// Verificar se é estudante
if ($_SESSION['user_nivel'] != 1) {
    header('Location: Dashboard.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Buscar informações do estudante
$stmt = $db->prepare("
    SELECT u.*, t.nome as turma_nome, t.turno as turma_turno
    FROM usuarios u 
    LEFT JOIN turmas t ON u.turma_id = t.id 
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$estudante = $stmt->fetch(PDO::FETCH_ASSOC);

// Buscar pagamentos
$stmt = $db->prepare("SELECT * FROM pagamentos WHERE usuario_id = ? ORDER BY mes DESC");
$pagamentos = $stmt->execute([$user_id]);
$pagamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar disciplinas e notas (tabela fictícia - você precisa criar)
$stmt = $db->prepare("
    SELECT d.nome as disciplina, n.nota, n.bimestre 
    FROM notas n 
    JOIN disciplinas d ON n.disciplina_id = d.id 
    WHERE n.usuario_id = ? 
    ORDER BY n.bimestre, d.nome
");
$notas = $stmt->execute([$user_id]);
$notas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar requerimentos
$stmt = $db->prepare("SELECT * FROM requerimentos WHERE usuario_id = ? ORDER BY created_at DESC");
$requerimentos = $stmt->execute([$user_id]);
$requerimentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ação atual (para o drawer)
$acao = $_GET['acao'] ?? 'dashboard';

// Processar novo requerimento
if(isset($_POST['action']) && $_POST['action'] == 'novo_requerimento') {
    $tipo = $_POST['tipo'];
    $descricao = $_POST['descricao'];
    $dias_solicitados = $_POST['dias_solicitados'] ?? null;
    
    try {
        $stmt = $db->prepare("
            INSERT INTO requerimentos (usuario_id, tipo, descricao, dias_solicitados, status) 
            VALUES (?, ?, ?, ?, 'pendente')
        ");
        $stmt->execute([$user_id, $tipo, $descricao, $dias_solicitados]);
        
        $success = 'Requerimento enviado com sucesso!';
    } catch(PDOException $e) {
        $error = 'Erro ao enviar requerimento: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SON EDU - Estudante</title>
    <link rel="stylesheet" href="css/main.css">
    <style>
        .calendario-pagamentos {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin: 15px 0;
        }
        .mes-pagamento {
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .mes-pago {
            background: #d4edda;
            color: #155724;
            border: 2px solid #28a745;
        }
        .mes-pendente {
            background: #f8d7da;
            color: #721c24;
            border: 2px solid #dc3545;
        }
        .mes-aviso {
            background: #fff3cd;
            color: #856404;
            border: 2px solid #ffc107;
            animation: pulse 2s infinite;
        }
        .mes-proximo {
            background: #cce7ff;
            color: #004085;
            border: 2px solid #007bff;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        .status-bolha {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }
        .status-aprovado { background: #28a745; }
        .status-pendente { background: #ffc107; }
        .status-recusado { background: #dc3545; }
        .table-notas {
            width: 100%;
            border-collapse: collapse;
        }
        .table-notas th, .table-notas td {
            padding: 10px;
            text-align: center;
            border: 1px solid #ddd;
        }
        .table-notas th {
            background: #667eea;
            color: white;
        }
        .media-final {
            font-weight: bold;
            background: #f8f9fa;
        }
        .requerimento-card {
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin: 10px 0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            border-left: 4px solid #007bff;
        }
        .requerimento-card.pendente { border-left-color: #ffc107; }
        .requerimento-card.aprovado { border-left-color: #28a745; }
        .requerimento-card.recusado { border-left-color: #dc3545; }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo-circle">
                    <img src="img/logo.png" alt="SON EDU">
                </div>
                <div class="logo-text">
                    <h2>SON EDU</h2>
                    <span>Área do Estudante</span>
                </div>
            </div>
            
            <nav class="sidebar-menu">
                <a href="?acao=dashboard" class="menu-item <?php echo $acao == 'dashboard' ? 'active' : ''; ?>">
                    <i>📊</i> Dashboard
                </a>
                <a href="?acao=pagamentos" class="menu-item <?php echo $acao == 'pagamentos' ? 'active' : ''; ?>">
                    <i>💰</i> Meus Pagamentos
                </a>
                <a href="?acao=notas" class="menu-item <?php echo $acao == 'notas' ? 'active' : ''; ?>">
                    <i>📝</i> Boletim de Notas
                </a>
                <a href="?acao=requerimentos" class="menu-item <?php echo $acao == 'requerimentos' ? 'active' : ''; ?>">
                    <i>📨</i> Meus Requerimentos
                </a>
                <a href="?acao=disciplinas" class="menu-item <?php echo $acao == 'disciplinas' ? 'active' : ''; ?>">
                    <i>📚</i> Minhas Disciplinas
                </a>
            </nav>
        </div>

        <!-- Conteúdo Principal -->
        <div class="main-content">
            <div class="header">
                <h1>Área do Estudante</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['user_nome'], 0, 1)); ?>
                    </div>
                    <span><?php echo $_SESSION['user_nome']; ?> (Estudante)</span>
                    <a href="php/auth.php?logout=true" class="logout-btn">Sair</a>
                </div>
            </div>

            <!-- Drawer Content -->
            <div class="drawer-content <?php echo $acao != 'dashboard' ? 'active' : ''; ?>">
                <?php
                switch($acao) {
                    case 'pagamentos':
                        include 'pages/estudante/pagamentos.php';
                        break;
                    case 'notas':
                        include 'pages/estudante/notas.php';
                        break;
                    case 'requerimentos':
                        include 'pages/estudante/requerimentos.php';
                        break;
                    case 'disciplinas':
                        include 'pages/estudante/disciplinas.php';
                        break;
                    default:
                        // Dashboard padrão
                        break;
                }
                ?>
            </div>

            <!-- Dashboard Principal -->
            <?php if($acao == 'dashboard'): ?>
            <!-- ... (código do dashboard anterior) ... -->
            <?php endif; ?>
        </div>
    </div>
</body>
</html>