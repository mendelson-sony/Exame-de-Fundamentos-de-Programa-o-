<?php
require_once 'php/auth.php';
$auth = new Auth();
$auth->requireNivel(3);

$database = new Database();
$db = $database->getConnection();

// Ação atual (para o drawer)
$acao = $_GET['acao'] ?? 'dashboard';

// ========== PROCESSAMENTO DE FORMULÁRIOS ==========

// Função para gerar código aleatório
function gerarCodigoEstudante() {
    return str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

// Criar usuário
if(isset($_POST['action']) && $_POST['action'] == 'create_user') {
    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
    $nivel_acesso = $_POST['nivel_acesso'];
    $turma_id = $_POST['turma_id'] ?? null;
    
    // Gerar código para estudantes
    $codigo_estudante = ($nivel_acesso == 1) ? gerarCodigoEstudante() : null;
    
    try {
        $stmt = $db->prepare("
            INSERT INTO usuarios (nome, email, senha, nivel_acesso, turma_id, codigo_estudante) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$nome, $email, $senha, $nivel_acesso, $turma_id, $codigo_estudante]);
        
        $success = 'Usuário criado com sucesso!' . ($codigo_estudante ? " Código do estudante: $codigo_estudante" : '');
    } catch(PDOException $e) {
        $error = 'Erro ao criar usuário: ' . $e->getMessage();
    }
}

// Criar turma
if(isset($_POST['action']) && $_POST['action'] == 'create_turma') {
    $nome = $_POST['nome'];
    $ano = $_POST['ano'];
    $turno = $_POST['turno'];
    
    try {
        // Validar turno
        if(!$database->validarTurno($turno)) {
            throw new Exception('Turno inválido!');
        }
        
        $stmt = $db->prepare("
            INSERT INTO turmas (nome, ano, turno) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$nome, $ano, $turno]);
        
        $success = 'Turma criada com sucesso!';
    } catch(PDOException $e) {
        $error = 'Erro ao criar turma: ' . $e->getMessage();
    } catch(Exception $e) {
        $error = $e->getMessage();
    }
}

// Registrar pagamento
if(isset($_POST['action']) && $_POST['action'] == 'registrar_pagamento') {
    $usuario_id = $_POST['usuario_id'];
    $mes = $_POST['mes'];
    $valor = $_POST['valor'];
    $status = $_POST['status'];
    
    try {
        $stmt = $db->prepare("
            INSERT INTO pagamentos (usuario_id, mes, valor, status) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$usuario_id, $mes, $valor, $status]);
        
        $success = 'Pagamento registrado com sucesso!';
    } catch(PDOException $e) {
        $error = 'Erro ao registrar pagamento: ' . $e->getMessage();
    }
}

// Adicionar horário
if(isset($_POST['action']) && $_POST['action'] == 'adicionar_horario') {
    $turma_id = $_POST['turma_id'];
    $horario_texto = $_POST['horario_texto'];
    
    try {
        // Processar o horário texto e converter para estrutura de dados
        $horario_estruturado = processarHorarioTexto($horario_texto);
        
        $stmt = $db->prepare("
            INSERT INTO horarios (turma_id, horario_json) 
            VALUES (?, ?)
        ");
        $stmt->execute([$turma_id, json_encode($horario_estruturado)]);
        
        $success = 'Horário adicionado com sucesso!';
    } catch(PDOException $e) {
        $error = 'Erro ao adicionar horário: ' . $e->getMessage();
    }
}

// Função para processar texto do horário
function processarHorarioTexto($texto) {
    $linhas = explode("\n", trim($texto));
    $horario = [];
    
    foreach($linhas as $linha) {
        $linha = trim($linha);
        if(empty($linha)) continue;
        
        // Exemplo de formato: Segunda 08:00-09:00 Matemática Sala 201
        if(preg_match('/(segunda|terça|quarta|quinta|sexta)\s+(\d{2}:\d{2})-(\d{2}:\d{2})\s+(.+?)\s+sala\s+(\w+)/i', $linha, $matches)) {
            $dia = strtolower($matches[1]);
            $inicio = $matches[2];
            $fim = $matches[3];
            $disciplina = $matches[4];
            $sala = $matches[5];
            
            $horario[] = [
                'dia' => $dia,
                'inicio' => $inicio,
                'fim' => $fim,
                'disciplina' => $disciplina,
                'sala' => $sala
            ];
        }
    }
    
    return $horario;
}

// ========== BUSCAS NO BANCO ==========

// Buscar turmas
$stmt_turmas = $db->query("SELECT * FROM turmas ORDER BY nome");
$turmas = $stmt_turmas->fetchAll(PDO::FETCH_ASSOC);

// Buscar usuários
$stmt_usuarios = $db->query("
    SELECT u.*, t.nome as turma_nome 
    FROM usuarios u 
    LEFT JOIN turmas t ON u.turma_id = t.id 
    ORDER BY u.nivel_acesso DESC, u.nome
");
$usuarios = $stmt_usuarios->fetchAll(PDO::FETCH_ASSOC);

// Buscar estudantes (apenas nível 1)
$stmt_estudantes = $db->query("SELECT * FROM usuarios WHERE nivel_acesso = 1 ORDER BY nome");
$estudantes = $stmt_estudantes->fetchAll(PDO::FETCH_ASSOC);

// Buscar professores (apenas nível 2)
$stmt_professores = $db->query("SELECT * FROM usuarios WHERE nivel_acesso = 2 ORDER BY nome");
$professores = $stmt_professores->fetchAll(PDO::FETCH_ASSOC);

// Buscar pagamentos
$stmt_pagamentos = $db->query("
    SELECT p.*, u.nome as estudante_nome 
    FROM pagamentos p 
    JOIN usuarios u ON p.usuario_id = u.id 
    ORDER BY p.created_at DESC
");
$pagamentos = $stmt_pagamentos->fetchAll(PDO::FETCH_ASSOC);

// Buscar horários (com verificação se a tabela existe)
try {
    $stmt_horarios = $db->query("
        SELECT h.*, t.nome as turma_nome 
        FROM horarios h 
        JOIN turmas t ON h.turma_id = t.id 
        ORDER BY t.nome
    ");
    $horarios = $stmt_horarios->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    // Tabela não existe ainda
    $horarios = [];
}

// Obter turnos disponíveis
$turnos_disponiveis = $database->getTurnosDisponiveis();

// Estatísticas para dashboard
$total_estudantes = count($estudantes);
$total_professores = count($professores);
$total_turmas = count($turmas);
$pagamentos_pagos = count(array_filter($pagamentos, function($p) { return $p['status'] == 'pago'; }));
$pagamentos_pendentes = count(array_filter($pagamentos, function($p) { return $p['status'] == 'pendente'; }));

// Ano e meses para pagamentos
$ano_atual = date('Y');
$meses = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 
          'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SON EDU - Admin</title>
    <link rel="stylesheet" href="css/main.css">
    <style>
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .btn-tab {
            padding: 10px 20px;
            border: none;
            background: #f8f9fa;
            border-radius: 5px 5px 0 0;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-tab.active {
            background: rgba(150, 234, 102, 1);
            color: white;
        }
        .status-mes {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 14px;
        }
        .status-mes.pago { background: #d4edda; color: #155724; }
        .status-mes.pendente { background: #f8d7da; color: #721c24; }
        .status-mes:hover { transform: scale(1.1); }
        .horario-grid {
            display: grid;
            grid-template-columns: 100px repeat(5, 1fr);
            gap: 1px;
            background-color: #ddd;
            border: 1px solid #ddd;
            margin: 15px 0;
        }
        .horario-cell {
            background-color: white;
            padding: 10px;
            min-height: 60px;
        }
        .horario-header {
            background-color: #f8f9fa;
            font-weight: 600;
            text-align: center;
        }
        .aula-item {
            background-color: #e3f2fd;
            padding: 5px;
            border-radius: 4px;
            margin-bottom: 5px;
            font-size: 12px;
        }
        .codigo-estudante {
            background: #f8f9fa;
            padding: 5px 10px;
            border-radius: 4px;
            font-family: monospace;
            font-weight: bold;
        }
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
        .preview-container {
            border: 2px dashed #007bff;
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
            background: #f8f9fa;
        }
        .preview-title {
            font-weight: bold;
            margin-bottom: 10px;
            color: #007bff;
        }
        .btn-preview {
            background: #17a2b8;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin: 5px 0;
        }
        .btn-preview:hover {
            background: #138496;
        }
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
                    <span>Painel Administrativo</span>
                </div>
            </div>
            
            <nav class="sidebar-menu">
                <a href="?acao=dashboard" class="menu-item <?php echo $acao == 'dashboard' ? 'active' : ''; ?>">
                    <i>📊</i> Dashboard
                </a>
                <a href="?acao=usuarios" class="menu-item <?php echo $acao == 'usuarios' ? 'active' : ''; ?>">
                    <i>👥</i> Gerenciar Usuários
                </a>
                <a href="?acao=turmas" class="menu-item <?php echo $acao == 'turmas' ? 'active' : ''; ?>">
                    <i>🏫</i> Gerenciar Turmas
                </a>
                <a href="?acao=pagamentos" class="menu-item <?php echo $acao == 'pagamentos' ? 'active' : ''; ?>">
                    <i>💰</i> Gerenciar Pagamentos
                </a>
                <a href="?acao=horarios" class="menu-item <?php echo $acao == 'horarios' ? 'active' : ''; ?>">
                    <i>🕐</i> Gerenciar Horários
                </a>
                <a href="?acao=relatorios" class="menu-item <?php echo $acao == 'relatorios' ? 'active' : ''; ?>">
                    <i>📈</i> Relatórios
                </a>
            </nav>
        </div>

        <!-- Conteúdo Principal -->
        <div class="main-content">
            <div class="header">
                <h1>Painel Administrativo</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['user_nome'], 0, 1)); ?>
                    </div>
                    <span><?php echo $_SESSION['user_nome']; ?> (Admin)</span>
                    <a href="php/auth.php?logout=true" class="logout-btn">Sair</a>
                </div>
            </div>

            <!-- Mensagens de Sucesso/Erro -->
            <?php if(isset($success)): ?>
                <div class="badge badge-success" style="padding: 10px; margin-bottom: 20px;">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if(isset($error)): ?>
                <div class="badge badge-danger" style="padding: 10px; margin-bottom: 20px;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Conteúdo Dinâmico Baseado na Ação -->
            <?php if($acao == 'dashboard'): ?>
                <!-- DASHBOARD -->
                <div class="card-grid">
                    <div class="card stat-card">
                        <div class="stat-icon">👨‍🎓</div>
                        <div class="stat-info">
                            <h4>Total de Estudantes</h4>
                            <div class="stat-number"><?php echo $total_estudantes; ?></div>
                        </div>
                    </div>
                    
                    <div class="card stat-card">
                        <div class="stat-icon">👨‍🏫</div>
                        <div class="stat-info">
                            <h4>Total de Professores</h4>
                            <div class="stat-number"><?php echo $total_professores; ?></div>
                        </div>
                    </div>
                    
                    <div class="card stat-card">
                        <div class="stat-icon">🏫</div>
                        <div class="stat-info">
                            <h4>Total de Turmas</h4>
                            <div class="stat-number"><?php echo $total_turmas; ?></div>
                        </div>
                    </div>
                    
                    <div class="card stat-card">
                        <div class="stat-icon">💰</div>
                        <div class="stat-info">
                            <h4>Pagamentos</h4>
                            <div class="stat-number">
                                <span style="color: #28a745;"><?php echo $pagamentos_pagos; ?>P</span> / 
                                <span style="color: #dc3545;"><?php echo $pagamentos_pendentes; ?>P</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="action-buttons">
                    <a href="?acao=usuarios" class="btn btn-primary btn-large">👥 Criar Novo Usuário</a>
                    <a href="?acao=turmas" class="btn btn-primary btn-large">🏫 Criar Nova Turma</a>
                    <a href="?acao=pagamentos" class="btn btn-success btn-large">💰 Registrar Pagamento</a>
                    <a href="?acao=horarios" class="btn btn-warning btn-large">🕐 Gerenciar Horários</a>
                </div>

            <?php elseif($acao == 'usuarios'): ?>
                <!-- GERENCIAR USUÁRIOS -->
                <div class="card">
                    <h2>👥 Gerenciar Usuários</h2>
                    <div class="card-grid">
                        <div class="card">
                            <h3>Criar Novo Usuário</h3>
                            <form method="POST">
                                <input type="hidden" name="action" value="create_user">
                                
                                <div class="form-group">
                                    <label>Nome Completo:</label>
                                    <input type="text" name="nome" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>Email:</label>
                                    <input type="email" name="email" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>Senha:</label>
                                    <input type="password" name="senha" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>Nível de Acesso:</label>
                                    <select name="nivel_acesso" id="nivelAcesso" required onchange="toggleTurmaField()">
                                        <option value="1">Estudante</option>
                                        <option value="2">Professor</option>
                                        <option value="3">Administrador</option>
                                    </select>
                                </div>
                                
                                <div class="form-group" id="turmaField">
                                    <label>Turma:</label>
                                    <select name="turma_id">
                                        <option value="">Selecione uma turma</option>
                                        <?php foreach($turmas as $turma): ?>
                                            <option value="<?php echo $turma['id']; ?>">
                                                <?php echo $turma['nome']; ?> - <?php echo $turma['turno']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Criar Usuário</button>
                            </form>
                        </div>

                        <div class="card">
                            <h3>Lista de Usuários (<?php echo count($usuarios); ?>)</h3>
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Nome</th>
                                            <th>Email</th>
                                            <th>Nível</th>
                                            <th>Código</th>
                                            <th>Turma</th>
                                            <th>Data</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($usuarios as $usuario): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($usuario['nome']); ?></td>
                                            <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                            <td>
                                                <span class="badge <?php 
                                                    echo $usuario['nivel_acesso'] == 1 ? 'badge-primary' : 
                                                         ($usuario['nivel_acesso'] == 2 ? 'badge-warning' : 'badge-danger'); 
                                                ?>">
                                                    <?php 
                                                    switch($usuario['nivel_acesso']) {
                                                        case 1: echo 'Estudante'; break;
                                                        case 2: echo 'Professor'; break;
                                                        case 3: echo 'Admin'; break;
                                                    }
                                                    ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if($usuario['codigo_estudante']): ?>
                                                    <span class="codigo-estudante"><?php echo $usuario['codigo_estudante']; ?></span>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo $usuario['turma_nome'] ?? '-'; ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($usuario['created_at'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lista de estudantes por turma para professores -->
                <?php if(isset($_GET['professor_turma'])): ?>
                <div class="card">
                    <h3>👨‍🎓 Estudantes da Turma</h3>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Nome</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $turma_id = $_GET['professor_turma'];
                                $stmt_estudantes_turma = $db->prepare("
                                    SELECT * FROM usuarios 
                                    WHERE nivel_acesso = 1 AND turma_id = ? 
                                    ORDER BY nome
                                ");
                                $stmt_estudantes_turma->execute([$turma_id]);
                                $estudantes_turma = $stmt_estudantes_turma->fetchAll(PDO::FETCH_ASSOC);
                                
                                foreach($estudantes_turma as $estudante): ?>
                                <tr>
                                    <td><span class="codigo-estudante"><?php echo $estudante['codigo_estudante'] ?? 'N/A'; ?></span></td>
                                    <td><?php echo htmlspecialchars($estudante['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($estudante['email']); ?></td>
                                    <td><span class="badge badge-success">Ativo</span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

            <?php elseif($acao == 'turmas'): ?>
                <!-- GERENCIAR TURMAS -->
                <div class="card">
                    <h2>🏫 Gerenciar Turmas</h2>
                    <div class="card-grid">
                        <div class="card">
                            <h3>Criar Nova Turma</h3>
                            <form method="POST">
                                <input type="hidden" name="action" value="create_turma">
                                
                                <div class="form-group">
                                    <label>Nome da Turma:</label>
                                    <input type="text" name="nome" required placeholder="Ex: 10ª A, 11ª B">
                                </div>
                                
                                <div class="form-group">
                                    <label>Ano:</label>
                                    <select name="ano" required>
                                        <option value="2024">2024</option>
                                        <option value="2025">2025</option>
                                        <option value="2026">2026</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Turno:</label>
                                    <select name="turno" required>
                                        <?php foreach($turnos_disponiveis as $turno): ?>
                                            <option value="<?php echo $turno; ?>"><?php echo $turno; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Criar Turma</button>
                            </form>
                        </div>

                        <div class="card">
                            <h3>Lista de Turmas (<?php echo count($turmas); ?>)</h3>
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Nome</th>
                                            <th>Ano</th>
                                            <th>Turno</th>
                                            <th>Data Criação</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($turmas as $turma): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($turma['nome']); ?></strong></td>
                                            <td><?php echo $turma['ano']; ?></td>
                                            <td><?php echo $turma['turno']; ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($turma['created_at'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif($acao == 'pagamentos'): ?>
                <!-- GERENCIAR PAGAMENTOS -->
                <div class="card">
                    <h2>💰 Gerenciar Pagamentos</h2>
                    
                    <!-- Abas -->
                    <div style="display: flex; gap: 10px; margin-bottom: 20px;">
                        <button onclick="showTab('registrar')" class="btn-tab active">➕ Registrar</button>
                        <button onclick="showTab('controle')" class="btn-tab">📊 Controle</button>
                        <button onclick="showTab('historico')" class="btn-tab">📋 Histórico</button>
                    </div>

                    <!-- Aba Registrar -->
                    <div id="tab-registrar" class="tab-content active">
                        <div class="card-grid">
                            <div class="card">
                                <h3>Registrar Pagamento</h3>
                                <form method="POST">
                                    <input type="hidden" name="action" value="registrar_pagamento">
                                    
                                    <div class="form-group">
                                        <label>Estudante:</label>
                                        <select name="usuario_id" required>
                                            <option value="">Selecione um estudante</option>
                                            <?php foreach($estudantes as $estudante): ?>
                                                <option value="<?php echo $estudante['id']; ?>">
                                                    <?php echo $estudante['nome']; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Mês:</label>
                                        <select name="mes" required>
                                            <?php foreach($meses as $mes): ?>
                                                <option value="<?php echo $mes . ' ' . $ano_atual; ?>">
                                                    <?php echo $mes . ' ' . $ano_atual; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Valor:</label>
                                        <input type="number" name="valor" step="0.01" value="4600" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Status:</label>
                                        <select name="status" required>
                                            <option value="pendente">Pendente</option>
                                            <option value="pago" selected>Pago</option>
                                        </select>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">Registrar Pagamento</button>
                                </form>
                            </div>

                            <div class="card">
                                <h3>📊 Resumo</h3>
                                <div style="display: flex; flex-direction: column; gap: 15px;">
                                    <div>
                                        <strong>Estudantes Cadastrados:</strong> <?php echo count($estudantes); ?>
                                    </div>
                                    <div>
                                        <strong>Pagamentos Registrados:</strong> <?php echo count($pagamentos); ?>
                                    </div>
                                    <div>
                                        <strong>Pagos:</strong> <span style="color: #28a745;"><?php echo $pagamentos_pagos; ?></span>
                                    </div>
                                    <div>
                                        <strong>Pendentes:</strong> <span style="color: #dc3545;"><?php echo $pagamentos_pendentes; ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Aba Controle -->
                    <div id="tab-controle" class="tab-content">
                        <div class="card">
                            <h3>Controle de Pagamentos - <?php echo $ano_atual; ?></h3>
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Estudante</th>
                                            <?php foreach($meses as $mes): ?>
                                                <th style="text-align: center;"><?php echo substr($mes, 0, 3); ?></th>
                                            <?php endforeach; ?>
                                            <th style="text-align: center;">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($estudantes as $estudante): 
                                        $total_pagos = 0;
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($estudante['nome']); ?></td>
                                            <?php foreach($meses as $mes): 
                                                $mes_completo = $mes . ' ' . $ano_atual;
                                                $stmt = $db->prepare("
                                                    SELECT status FROM pagamentos 
                                                    WHERE usuario_id = ? AND mes = ? 
                                                    LIMIT 1
                                                ");
                                                $stmt->execute([$estudante['id'], $mes_completo]);
                                                $pagamento = $stmt->fetch(PDO::FETCH_ASSOC);
                                                
                                                $status = $pagamento ? $pagamento['status'] : 'pendente';
                                                if($status == 'pago') $total_pagos++;
                                            ?>
                                            <td style="text-align: center;">
                                                <div class="status-mes <?php echo $status == 'pago' ? 'pago' : 'pendente'; ?>">
                                                    <?php echo $status == 'pago' ? '✅' : '❌'; ?>
                                                </div>
                                            </td>
                                            <?php endforeach; ?>
                                            <td style="text-align: center;">
                                                <strong><?php echo $total_pagos; ?>/12</strong>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Aba Histórico -->
                    <div id="tab-historico" class="tab-content">
                        <div class="card">
                            <h3>Histórico de Pagamentos</h3>
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Estudante</th>
                                            <th>Mês</th>
                                            <th>Valor</th>
                                            <th>Status</th>
                                            <th>Data</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($pagamentos as $pagamento): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($pagamento['estudante_nome']); ?></td>
                                            <td><?php echo $pagamento['mes']; ?></td>
                                            <td>Mzn<?php echo number_format($pagamento['valor'], 2, ',', '.'); ?></td>
                                            <td>
                                                <span class="badge <?php echo $pagamento['status'] == 'pago' ? 'badge-success' : 'badge-danger'; ?>">
                                                    <?php echo ucfirst($pagamento['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($pagamento['created_at'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif($acao == 'horarios'): ?>
                <!-- GERENCIAR HORÁRIOS -->
                <div class="card">
                    <h2>🕐 Gerenciar Horários</h2>
                    
                    <?php if(empty($horarios)): ?>
                    <div class="alert-info">
                        <strong>⚠️ Atenção:</strong> A tabela de horários ainda não foi criada. 
                        O sistema funcionará normalmente após criar o primeiro horário.
                    </div>
                    <?php endif; ?>
                    
                    <div class="card-grid">
                        <div class="card">
                            <h3>Adicionar Horário</h3>
                            <form method="POST" id="horarioForm">
                                <input type="hidden" name="action" value="adicionar_horario">
                                
                                <div class="form-group">
                                    <label>Turma:</label>
                                    <select name="turma_id" id="turmaSelect" required>
                                        <option value="">Selecione uma turma</option>
                                        <?php foreach($turmas as $turma): ?>
                                            <option value="<?php echo $turma['id']; ?>">
                                                <?php echo $turma['nome']; ?> - <?php echo $turma['turno']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Horário (Formato texto):</label>
                                    <textarea name="horario_texto" id="horarioTexto" rows="10" required placeholder="Exemplo:
Segunda 08:00-09:00 Matemática Sala 201
Segunda 09:00-10:00 Português Sala 105
Terça 08:00-09:00 Física Sala 301
..."></textarea>
                                    <small>Formato: Dia HH:MM-HH:MM Disciplina Sala XX</small>
                                </div>
                                
                                <button type="button" class="btn-preview" onclick="previewHorario()">👁️ Pré-visualizar Horário</button>
                                <button type="submit" class="btn btn-primary">Adicionar Horário</button>
                            </form>

                            <!-- Área de pré-visualização -->
                            <div id="previewArea" class="preview-container" style="display: none;">
                                <div class="preview-title">Pré-visualização do Horário</div>
                                <div id="previewContent"></div>
                            </div>
                        </div>

                        <div class="card">
                            <h3>Horários Existentes</h3>
                            <?php if(empty($horarios)): ?>
                                <p>Nenhum horário cadastrado ainda.</p>
                            <?php else: ?>
                                <?php foreach($horarios as $horario): 
                                    $horario_data = json_decode($horario['horario_json'], true);
                                ?>
                                <div style="margin-bottom: 20px; padding: 15px; border: 1px solid #ddd; border-radius: 8px;">
                                    <h4>Turma: <?php echo $horario['turma_nome']; ?></h4>
                                    
                                    <div class="horario-grid">
                                        <div class="horario-cell horario-header">Horário</div>
                                        <div class="horario-cell horario-header">Segunda</div>
                                        <div class="horario-cell horario-header">Terça</div>
                                        <div class="horario-cell horario-header">Quarta</div>
                                        <div class="horario-cell horario-header">Quinta</div>
                                        <div class="horario-cell horario-header">Sexta</div>
                                        
                                        <?php
                                        $horarios_por_dia = [];
                                        foreach($horario_data as $aula) {
                                            $chave = $aula['inicio'] . '-' . $aula['fim'];
                                            $horarios_por_dia[$chave][$aula['dia']] = $aula;
                                        }
                                        
                                        foreach($horarios_por_dia as $periodo => $aulas_dia): 
                                            list($inicio, $fim) = explode('-', $periodo);
                                        ?>
                                        <div class="horario-cell horario-header"><?php echo $inicio; ?><br><?php echo $fim; ?></div>
                                        <?php 
                                        $dias = ['segunda', 'terça', 'quarta', 'quinta', 'sexta'];
                                        foreach($dias as $dia): 
                                            $aula = $aulas_dia[$dia] ?? null;
                                        ?>
                                        <div class="horario-cell">
                                            <?php if($aula): ?>
                                            <div class="aula-item">
                                                <strong><?php echo $aula['disciplina']; ?></strong><br>
                                                <?php echo $aula['sala']; ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        <?php endforeach; ?>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php elseif($acao == 'relatorios'): ?>
                <!-- RELATÓRIOS -->
                <div class="card">
                    <h2>📈 Relatórios</h2>
                    <div class="card-grid">
                        <div class="card">
                            <h3>📊 Estatísticas Gerais</h3>
                            <div style="display: flex; flex-direction: column; gap: 15px;">
                                <div>
                                    <strong>Total de Usuários:</strong> <?php echo count($usuarios); ?>
                                </div>
                                <div>
                                    <strong>Estudantes:</strong> <?php echo $total_estudantes; ?>
                                </div>
                                <div>
                                    <strong>Professores:</strong> <?php echo $total_professores; ?>
                                </div>
                                <div>
                                    <strong>Turmas:</strong> <?php echo $total_turmas; ?>
                                </div>
                                <div>
                                    <strong>Pagamentos:</strong> <?php echo count($pagamentos); ?>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

            <?php endif; ?>
        </div>
    </div>

    <script>
    // Controle das abas de pagamentos
    function showTab(tabName) {
        // Esconder todas as abas
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });
        document.querySelectorAll('.btn-tab').forEach(btn => {
            btn.classList.remove('active');
        });
        
        // Mostrar aba selecionada
        document.getElementById('tab-' + tabName).classList.add('active');
        event.target.classList.add('active');
    }

    // Mostrar/ocultar campo turma baseado no nível de acesso
    function toggleTurmaField() {
        const nivel = document.getElementById('nivelAcesso').value;
        const turmaField = document.getElementById('turmaField');
        
        if(nivel == 3) { // Admin
            turmaField.style.display = 'none';
        } else {
            turmaField.style.display = 'block';
        }
    }

    // Função para pré-visualizar horário
    function previewHorario() {
        const horarioTexto = document.getElementById('horarioTexto').value;
        const turmaSelect = document.getElementById('turmaSelect');
        const turmaNome = turmaSelect.options[turmaSelect.selectedIndex].text;
        
        if (!horarioTexto.trim()) {
            alert('Por favor, insira o horário para pré-visualizar.');
            return;
        }
        
        if (!turmaSelect.value) {
            alert('Por favor, selecione uma turma.');
            return;
        }
        
        // Processar o texto do horário (simulação do processamento PHP)
        const linhas = horarioTexto.split('\n');
        const horarioEstruturado = [];
        
        linhas.forEach(linha => {
            linha = linha.trim();
            if (!linha) return;
            
            // Regex para processar o formato
            const regex = /(segunda|terça|quarta|quinta|sexta)\s+(\d{2}:\d{2})-(\d{2}:\d{2})\s+(.+?)\s+sala\s+(\w+)/i;
            const matches = linha.match(regex);
            
            if (matches) {
                horarioEstruturado.push({
                    dia: matches[1].toLowerCase(),
                    inicio: matches[2],
                    fim: matches[3],
                    disciplina: matches[4],
                    sala: matches[5]
                });
            }
        });
        
        // Gerar preview
        let previewHTML = `<h4>Turma: ${turmaNome}</h4>`;
        
        if (horarioEstruturado.length === 0) {
            previewHTML += '<p style="color: #dc3545;">❌ Formato inválido. Use: Dia HH:MM-HH:MM Disciplina Sala XX</p>';
        } else {
            previewHTML += '<div class="horario-grid">';
            previewHTML += '<div class="horario-cell horario-header">Horário</div>';
            previewHTML += '<div class="horario-cell horario-header">Segunda</div>';
            previewHTML += '<div class="horario-cell horario-header">Terça</div>';
            previewHTML += '<div class="horario-cell horario-header">Quarta</div>';
            previewHTML += '<div class="horario-cell horario-header">Quinta</div>';
            previewHTML += '<div class="horario-cell horario-header">Sexta</div>';
            
            // Agrupar por horário
            const horariosPorDia = {};
            horarioEstruturado.forEach(aula => {
                const chave = aula.inicio + '-' + aula.fim;
                if (!horariosPorDia[chave]) {
                    horariosPorDia[chave] = {};
                }
                horariosPorDia[chave][aula.dia] = aula;
            });
            
            // Gerar grade
            Object.keys(horariosPorDia).forEach(periodo => {
                const [inicio, fim] = periodo.split('-');
                previewHTML += `<div class="horario-cell horario-header">${inicio}<br>${fim}</div>`;
                
                const dias = ['segunda', 'terça', 'quarta', 'quinta', 'sexta'];
                dias.forEach(dia => {
                    const aula = horariosPorDia[periodo][dia];
                    previewHTML += '<div class="horario-cell">';
                    if (aula) {
                        previewHTML += `<div class="aula-item">
                            <strong>${aula.disciplina}</strong><br>
                            ${aula.sala}
                        </div>`;
                    }
                    previewHTML += '</div>';
                });
            });
            
            previewHTML += '</div>';
        }
        
        document.getElementById('previewContent').innerHTML = previewHTML;
        document.getElementById('previewArea').style.display = 'block';
    }

    // Inicializar
    document.addEventListener('DOMContentLoaded', function() {
        showTab('registrar');
        toggleTurmaField();
    });

    // Função para visualizar estudantes da turma do professor
    function verEstudantesTurma(turmaId) {
        window.location.href = '?acao=usuarios&professor_turma=' + turmaId;
    }
    </script>
</body>
</html>