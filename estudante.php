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
$stmt->execute([$user_id]);
$pagamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ação atual (para o drawer)
$acao = $_GET['acao'] ?? 'dashboard';
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SON EDU - Estudante</title>
    <link rel="stylesheet" href="css/main.css">
    <style>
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
            min-height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        .horario-header {
            background-color: #007bff;
            color: white;
            font-weight: 600;
            text-align: center;
        }
        .aula-item {
            background-color: #e3f2fd;
            padding: 8px;
            border-radius: 6px;
            width: 100%;
            font-size: 12px;
        }
        .aula-item strong {
            display: block;
            margin-bottom: 3px;
        }
        
        /* Responsividade */
        @media (max-width: 768px) {
            .horario-grid {
                display: none;
            }
            .horarios-mobile {
                display: block !important;
            }
        }
        @media (min-width: 769px) {
            .horarios-mobile {
                display: none !important;
            }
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
                    <span>Área do Estudante</span>
                </div>
            </div>
            
            <nav class="sidebar-menu">
                <a href="?acao=dashboard" class="menu-item <?php echo $acao == 'dashboard' ? 'active' : ''; ?>">
                    <i>📊</i> Dashboard
                </a>
                <a href="?acao=perfil" class="menu-item <?php echo $acao == 'perfil' ? 'active' : ''; ?>">
                    <i>👤</i> Meu Perfil
                </a>
                <a href="?acao=pagamentos" class="menu-item <?php echo $acao == 'pagamentos' ? 'active' : ''; ?>">
                    <i>💰</i> Meus Pagamentos
                </a>
                <a href="?acao=horarios" class="menu-item <?php echo $acao == 'horarios' ? 'active' : ''; ?>">
                    <i>🕒</i> Meus Horários
                </a>
                <a href="?acao=notas" class="menu-item <?php echo $acao == 'notas' ? 'active' : ''; ?>">
                    <i>📝</i> Minhas Notas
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
                    case 'perfil':
                        // Conteúdo do Perfil
                        ?>
                        <div class="card">
                            <h3>👤 Meu Perfil</h3>
                            <div class="card-grid">
                                <div class="card">
                                    <h4>Informações Pessoais</h4>
                                    <div class="info-list">
                                        <div class="info-item">
                                            <strong>Nome Completo:</strong> <?php echo htmlspecialchars($estudante['nome']); ?>
                                        </div>
                                        <div class="info-item">
                                            <strong>Email:</strong> <?php echo htmlspecialchars($estudante['email']); ?>
                                        </div>
                                        <div class="info-item">
                                            <strong>Turma:</strong> <?php echo $estudante['turma_nome'] ?? 'Não atribuída'; ?>
                                        </div>
                                        <div class="info-item">
                                            <strong>Turno:</strong> <?php echo $estudante['turma_turno'] ?? '-'; ?>
                                        </div>
                                        <div class="info-item">
                                            <strong>Data de Cadastro:</strong> <?php echo date('d/m/Y', strtotime($estudante['created_at'])); ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="card">
                                    <h4>📞 Contato</h4>
                                    <p>Para alterações no seu perfil, entre em contato com a administração.</p>
                                    <div style="margin-top: 15px;">
                                        <a href="mailto:admin@escola.com" class="btn btn-primary">📧 Enviar Email</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php
                        break;
                        
                    case 'pagamentos':
                        // Conteúdo dos Pagamentos
                        ?>
                        <div class="card">
                            <h3>💰 Meus Pagamentos</h3>
                            
                            <?php if(count($pagamentos) > 0): ?>
                                <div class="table-container">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Mês</th>
                                                <th>Valor</th>
                                                <th>Status</th>
                                                <th>Data do Registro</th>
                                                <th>Data do Pagamento</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($pagamentos as $pagamento): ?>
                                            <tr>
                                                <td><?php echo $pagamento['mes']; ?></td>
                                                <td>MZN<?php echo number_format($pagamento['valor'], 2, ',', '.'); ?></td>
                                                <td>
                                                    <span class="badge <?php echo $pagamento['status'] == 'pago' ? 'badge-success' : 'badge-danger'; ?>">
                                                        <?php echo ucfirst($pagamento['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('d/m/Y', strtotime($pagamento['created_at'])); ?></td>
                                                <td>
                                                    <?php echo $pagamento['data_pagamento'] ? date('d/m/Y', strtotime($pagamento['data_pagamento'])) : '-'; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <div style="margin-top: 20px; display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <strong>Total Pago:</strong> MZN
                                        <?php 
                                        $total_pago = 0;
                                        foreach($pagamentos as $pagamento) {
                                            if($pagamento['status'] == 'pago') {
                                                $total_pago += $pagamento['valor'];
                                            }
                                        }
                                        echo number_format($total_pago, 2, ',', '.');
                                        ?>
                                    </div>
                                    <div>
                                        <strong>Total Pendente:</strong> MZN
                                        <?php 
                                        $total_pendente = 0;
                                        foreach($pagamentos as $pagamento) {
                                            if($pagamento['status'] == 'pendente') {
                                                $total_pendente += $pagamento['valor'];
                                            }
                                        }
                                        echo number_format($total_pendente, 2, ',', '.');
                                        ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <p style="text-align: center; color: #666; font-style: italic; padding: 40px;">
                                    Nenhum pagamento registrado.
                                </p>
                            <?php endif; ?>
                        </div>
                        <?php
                        break;
                        
                    case 'horarios':
                        // Conteúdo dos Horários
                        ?>
                        <div class="card">
                            <h3>🕒 Meus Horários</h3>
                            
                            <?php if($estudante['turma_nome']): ?>
                                <div class="card">
                                    <h4>Horário da Turma: <?php echo $estudante['turma_nome']; ?></h4>
                                    <p style="color: #666; margin-bottom: 20px;">
                                        Turno: <?php echo $estudante['turma_turno']; ?>
                                    </p>
                                    
                                    <?php
                                    // Buscar horários da turma do estudante
                                    try {
                                        $stmt_horarios = $db->prepare("
                                            SELECT h.*, t.nome as turma_nome 
                                            FROM horarios h 
                                            JOIN turmas t ON h.turma_id = t.id 
                                            WHERE h.turma_id = ? 
                                            ORDER BY h.created_at DESC 
                                            LIMIT 1
                                        ");
                                        $stmt_horarios->execute([$estudante['turma_id']]);
                                        $horario_turma = $stmt_horarios->fetch(PDO::FETCH_ASSOC);
                                        
                                        if($horario_turma && !empty($horario_turma['horario_json'])):
                                            $horario_data = json_decode($horario_turma['horario_json'], true);
                                    ?>
                                            <!-- Grade de Horários para Desktop -->
                                            <div class="horario-grid">
                                                <div class="horario-cell horario-header">Horário</div>
                                                <div class="horario-cell horario-header">Segunda</div>
                                                <div class="horario-cell horario-header">Terça</div>
                                                <div class="horario-cell horario-header">Quarta</div>
                                                <div class="horario-cell horario-header">Quinta</div>
                                                <div class="horario-cell horario-header">Sexta</div>
                                                
                                                <?php
                                                // Agrupar aulas por horário
                                                $horarios_por_periodo = [];
                                                foreach($horario_data as $aula) {
                                                    $periodo = $aula['inicio'] . '-' . $aula['fim'];
                                                    if(!isset($horarios_por_periodo[$periodo])) {
                                                        $horarios_por_periodo[$periodo] = [];
                                                    }
                                                    $horarios_por_periodo[$periodo][$aula['dia']] = $aula;
                                                }
                                                
                                                // Gerar grade de horários
                                                foreach($horarios_por_periodo as $periodo => $aulas_dia): 
                                                    list($inicio, $fim) = explode('-', $periodo);
                                                ?>
                                                    <div class="horario-cell horario-header">
                                                        <?php echo $inicio; ?><br><?php echo $fim; ?>
                                                    </div>
                                                    
                                                    <?php 
                                                    $dias_semana = ['segunda', 'terça', 'quarta', 'quinta', 'sexta'];
                                                    foreach($dias_semana as $dia): 
                                                        $aula = $aulas_dia[$dia] ?? null;
                                                    ?>
                                                    <div class="horario-cell">
                                                        <?php if($aula): ?>
                                                        <div class="aula-item">
                                                            <strong><?php echo htmlspecialchars($aula['disciplina']); ?></strong>
                                                            <br>
                                                            <small><?php echo htmlspecialchars($aula['sala']); ?></small>
                                                        </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php endforeach; ?>
                                                <?php endforeach; ?>
                                            </div>
                                            
                                            <!-- Visualização Mobile -->
                                            <div class="horarios-mobile">
                                                <?php 
                                                // Agrupar por dia da semana
                                                $horarios_por_dia = [];
                                                foreach($horario_data as $aula) {
                                                    $horarios_por_dia[$aula['dia']][] = $aula;
                                                }
                                                
                                                $dias_ordenados = ['segunda', 'terça', 'quarta', 'quinta', 'sexta'];
                                                foreach($dias_ordenados as $dia):
                                                    if(isset($horarios_por_dia[$dia])):
                                                ?>
                                                    <div class="card" style="margin-bottom: 15px;">
                                                        <h4 style="background: #007bff; color: white; padding: 10px; margin: -15px -15px 15px -15px; border-radius: 8px 8px 0 0; text-transform: capitalize;">
                                                            <?php echo $dia; ?>
                                                        </h4>
                                                        <?php foreach($horarios_por_dia[$dia] as $aula): ?>
                                                            <div style="padding: 10px; border-bottom: 1px solid #eee; margin-bottom: 10px;">
                                                                <div><strong>Disciplina:</strong> <?php echo htmlspecialchars($aula['disciplina']); ?></div>
                                                                <div><strong>Horário:</strong> <?php echo $aula['inicio']; ?> - <?php echo $aula['fim']; ?></div>
                                                                <div><strong>Sala:</strong> <?php echo htmlspecialchars($aula['sala']); ?></div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php 
                                                    endif;
                                                endforeach; 
                                                ?>
                                            </div>
                                            
                                        <?php else: ?>
                                            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px;">
                                                <p style="text-align: center; color: #666; font-style: italic;">
                                                    Horário ainda não foi definido para sua turma.
                                                    Entre em contato com a administração.
                                                </p>
                                            </div>
                                        <?php endif; ?>
                                        
                                    <?php
                                    } catch(PDOException $e) {
                                        echo '<div style="background: #f8f9fa; padding: 20px; border-radius: 8px;">
                                                <p style="text-align: center; color: #666; font-style: italic;">
                                                    Horário ainda não foi definido para sua turma.
                                                </p>
                                              </div>';
                                    }
                                    ?>
                                </div>
                            <?php else: ?>
                                <div class="card">
                                    <h4>Informações de Horário</h4>
                                    <p style="color: #666;">
                                        Você ainda não foi atribuído a uma turma. 
                                        Entre em contato com a administração para regularizar sua situação.
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php
                        break;
                        
                    case 'notas':
                        // Conteúdo das Notas
                        ?>
                        <div class="card">
                            <h3>📝 Minhas Notas</h3>
                            
                            <div class="card">
                                <h4>Boletim Escolar</h4>
                                
                                <?php if($estudante['turma_nome']): ?>
                                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px;">
                                        <p style="text-align: center; color: #666; font-style: italic;">
                                            Sistema de notas será disponibilizado em breve.
                                            <br>
                                            Turma: <?php echo $estudante['turma_nome']; ?> - <?php echo $estudante['turma_turno']; ?>
                                        </p>
                                    </div>
                                    
                                    <div style="margin-top: 20px;">
                                        <h5>📊 Médias Semestrais</h5>
                                        <p style="color: #666;">
                                            As médias serão calculadas e disponibilizadas após o fechamento de cada bimestre.
                                        </p>
                                    </div>
                                <?php else: ?>
                                    <p style="color: #666; text-align: center; padding: 40px;">
                                        Você ainda não foi atribuído a uma turma.
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php
                        break;
                        
                    default:
                        // Dashboard padrão - já tratado abaixo
                        break;
                }
                ?>
            </div>

            <!-- Dashboard Principal (visível apenas quando não há ação específica) -->
            <?php if($acao == 'dashboard'): ?>
            <div class="card-grid">
                <div class="card">
                    <h3>📋 Minhas Informações</h3>
                    <div class="info-list">
                        <div class="info-item">
                            <strong>Nome:</strong> <?php echo htmlspecialchars($estudante['nome']); ?>
                        </div>
                        <div class="info-item">
                            <strong>Email:</strong> <?php echo htmlspecialchars($estudante['email']); ?>
                        </div>
                        <div class="info-item">
                            <strong>Turma:</strong> <?php echo $estudante['turma_nome'] ?? 'Não atribuída'; ?>
                        </div>
                        <div class="info-item">
                            <strong>Turno:</strong> <?php echo $estudante['turma_turno'] ?? '-'; ?>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <h3>💰 Status de Pagamentos</h3>
                    <?php 
                    $total_pagos = 0;
                    $total_pendentes = 0;
                    foreach($pagamentos as $pagamento) {
                        if($pagamento['status'] == 'pago') $total_pagos++;
                        else $total_pendentes++;
                    }
                    ?>
                    <div style="display: flex; gap: 20px; margin-top: 15px;">
                        <div style="text-align: center; flex: 1;">
                            <div style="font-size: 24px; font-weight: bold; color: #28a745;">
                                <?php echo $total_pagos; ?>
                            </div>
                            <div style="font-size: 12px; color: #666;">Pagos</div>
                        </div>
                        <div style="text-align: center; flex: 1;">
                            <div style="font-size: 24px; font-weight: bold; color: #dc3545;">
                                <?php echo $total_pendentes; ?>
                            </div>
                            <div style="font-size: 12px; color: #666;">Pendentes</div>
                        </div>
                    </div>
                </div>
                
                <!-- NOVO CARD: Aulas de Hoje -->
                <div class="card">
                    <h3>📅 Aulas de Hoje</h3>
                    <?php
                    if($estudante['turma_id']):
                        try {
                            $stmt_horario_hoje = $db->prepare("
                                SELECT horario_json FROM horarios 
                                WHERE turma_id = ? 
                                ORDER BY created_at DESC 
                                LIMIT 1
                            ");
                            $stmt_horario_hoje->execute([$estudante['turma_id']]);
                            $horario_hoje = $stmt_horario_hoje->fetch(PDO::FETCH_ASSOC);
                            
                            if($horario_hoje && !empty($horario_hoje['horario_json'])):
                                $horario_data = json_decode($horario_hoje['horario_json'], true);
                                $dia_semana_hoje = strtolower(date('l'));
                                $dias_portugues = [
                                    'monday' => 'segunda',
                                    'tuesday' => 'terça', 
                                    'wednesday' => 'quarta',
                                    'thursday' => 'quinta',
                                    'friday' => 'sexta'
                                ];
                                $dia_hoje = $dias_portugues[$dia_semana_hoje] ?? '';
                                
                                $aulas_hoje = array_filter($horario_data, function($aula) use ($dia_hoje) {
                                    return $aula['dia'] === $dia_hoje;
                                });
                                
                                if(count($aulas_hoje) > 0):
                                    usort($aulas_hoje, function($a, $b) {
                                        return strtotime($a['inicio']) - strtotime($b['inicio']);
                                    });
                    ?>
                                    <div style="margin-top: 10px;">
                                        <?php foreach($aulas_hoje as $aula): ?>
                                            <div style="background: #e8f5e8; padding: 10px; margin: 8px 0; border-radius: 6px; border-left: 4px solid #28a745;">
                                                <strong><?php echo htmlspecialchars($aula['disciplina']); ?></strong>
                                                <br>
                                                <small>⏰ <?php echo $aula['inicio']; ?> - <?php echo $aula['fim']; ?></small>
                                                <br>
                                                <small>🏫 <?php echo htmlspecialchars($aula['sala']); ?></small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p style="text-align: center; color: #666; font-style: italic; margin-top: 15px;">
                                        Não há aulas hoje. 😊
                                    </p>
                                <?php endif; ?>
                            <?php else: ?>
                                <p style="text-align: center; color: #666; font-style: italic; margin-top: 15px;">
                                    Horário não disponível.
                                </p>
                            <?php endif; ?>
                        <?php
                        } catch(PDOException $e) {
                            echo '<p style="text-align: center; color: #666; font-style: italic; margin-top: 15px;">
                                    Horário não disponível.
                                  </p>';
                        }
                    else: ?>
                        <p style="text-align: center; color: #666; font-style: italic; margin-top: 15px;">
                            Turma não atribuída.
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <h3>📅 Meus Últimos Pagamentos</h3>
                <?php if(count($pagamentos) > 0): ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Mês</th>
                                    <th>Valor</th>
                                    <th>Status</th>
                                    <th>Data</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach(array_slice($pagamentos, 0, 5) as $pagamento): ?>
                                <tr>
                                    <td><?php echo $pagamento['mes']; ?></td>
                                    <td>MZN<?php echo number_format($pagamento['valor'], 2, ',', '.'); ?></td>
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
                <?php else: ?>
                    <p style="text-align: center; color: #666; font-style: italic; padding: 20px;">
                        Nenhum pagamento registrado.
                    </p>
                <?php endif; ?>
            </div>

            <div class="card-grid">
                <div class="card">
                    <h3>🚀 Ações Rápidas</h3>
                    <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 15px;">
                        <a href="?acao=perfil" class="btn btn-primary">👤 Ver Meu Perfil</a>
                        <a href="?acao=pagamentos" class="btn btn-primary">💰 Ver Todos Pagamentos</a>
                        <a href="?acao=horarios" class="btn btn-primary">🕒 Ver Horários</a>
                    </div>
                </div>
                
                <div class="card">
                    <h3>📊 Estatísticas</h3>
                    <div style="display: flex; flex-direction: column; gap: 15px; margin-top: 15px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span>Pagamentos em Dia:</span>
                            <span class="badge <?php echo $total_pendentes == 0 ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo $total_pendentes == 0 ? 'Sim' : 'Não'; ?>
                            </span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span>Total de Pagamentos:</span>
                            <span class="badge badge-primary"><?php echo count($pagamentos); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span>Status da Turma:</span>
                            <span class="badge badge-primary">Ativa</span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Toggle do menu mobile
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggle = document.querySelector('.menu-toggle');
            const sidebar = document.querySelector('.sidebar');
            
            if (menuToggle) {
                menuToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                });
            }
        });
    </script>
</body>
</html>