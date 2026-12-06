<?php
require_once 'php/auth.php';
$auth = new Auth();
$auth->requireNivel(2); // Apenas professores

$database = new Database();
$db = $database->getConnection();
$professor_id = $_SESSION['user_id'];

// Ação atual
$acao = $_GET['acao'] ?? 'dashboard';

// ========== BUSCAS NO BANCO ==========

// Buscar disciplinas do professor
$stmt_disciplinas = $db->prepare("
    SELECT pd.*, d.nome as disciplina_nome, t.nome as turma_nome, t.turno as turma_turno
    FROM professor_disciplinas pd
    JOIN disciplinas d ON pd.disciplina_id = d.id
    JOIN turmas t ON pd.turma_id = t.id
    WHERE pd.professor_id = ?
    ORDER BY t.nome, d.nome
");
$stmt_disciplinas->execute([$professor_id]);
$disciplinas_professor = $stmt_disciplinas->fetchAll(PDO::FETCH_ASSOC);

// Buscar turmas do professor
$turmas_professor = [];
foreach($disciplinas_professor as $disciplina) {
    $turma_id = $disciplina['turma_id'];
    if(!isset($turmas_professor[$turma_id])) {
        $turmas_professor[$turma_id] = [
            'id' => $turma_id,
            'nome' => $disciplina['turma_nome'],
            'turno' => $disciplina['turma_turno'],
            'disciplinas' => []
        ];
    }
    $turmas_professor[$turma_id]['disciplinas'][] = [
        'id' => $disciplina['disciplina_id'],
        'nome' => $disciplina['disciplina_nome']
    ];
}

// Buscar estudantes das turmas do professor
$estudantes_professor = [];
foreach($turmas_professor as $turma) {
    $stmt_estudantes = $db->prepare("
        SELECT u.id, u.nome, u.email, u.codigo_estudante
        FROM usuarios u
        WHERE u.turma_id = ? AND u.nivel_acesso = 1
        ORDER BY u.nome
    ");
    $stmt_estudantes->execute([$turma['id']]);
    $estudantes_professor[$turma['id']] = $stmt_estudantes->fetchAll(PDO::FETCH_ASSOC);
}

// Buscar horários do professor
$horarios_professor = [];
try {
    $stmt_horarios = $db->prepare("
        SELECT h.*, t.nome as turma_nome, t.turno as turma_turno
        FROM horarios h
        JOIN turmas t ON h.turma_id = t.id
        WHERE h.turma_id IN (
            SELECT DISTINCT turma_id FROM professor_disciplinas WHERE professor_id = ?
        )
        ORDER BY t.nome
    ");
    $stmt_horarios->execute([$professor_id]);
    $horarios_data = $stmt_horarios->fetchAll(PDO::FETCH_ASSOC);
    
    foreach($horarios_data as $horario) {
        $horario_json = json_decode($horario['horario_json'], true);
        foreach($horario_json as $aula) {
            // Verificar se esta aula é de uma disciplina do professor
            foreach($disciplinas_professor as $disciplina) {
                if($disciplina['turma_id'] == $horario['turma_id'] && 
                   stripos($aula['disciplina'], $disciplina['disciplina_nome']) !== false) {
                    $horarios_professor[] = [
                        'turma' => $horario['turma_nome'],
                        'turno' => $horario['turma_turno'],
                        'dia' => $aula['dia'],
                        'inicio' => $aula['inicio'],
                        'fim' => $aula['fim'],
                        'disciplina' => $aula['disciplina'],
                        'sala' => $aula['sala']
                    ];
                }
            }
        }
    }
} catch(PDOException $e) {
    $horarios_professor = [];
}

// Buscar notas já lançadas
$notas_professor = [];
try {
    $stmt_notas = $db->prepare("
        SELECT n.*, u.nome as estudante_nome, u.codigo_estudante, 
               d.nome as disciplina_nome, t.nome as turma_nome
        FROM notas n
        JOIN usuarios u ON n.estudante_id = u.id
        JOIN disciplinas d ON n.disciplina_id = d.id
        JOIN turmas t ON n.turma_id = t.id
        WHERE n.professor_id = ?
        ORDER BY n.created_at DESC
        LIMIT 50
    ");
    $stmt_notas->execute([$professor_id]);
    $notas_professor = $stmt_notas->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $notas_professor = [];
}

// ========== PROCESSAMENTO DE FORMULÁRIOS ==========

// Publicar notas
if(isset($_POST['action']) && $_POST['action'] == 'publicar_nota') {
    $estudante_id = $_POST['estudante_id'];
    $disciplina_id = $_POST['disciplina_id'];
    $turma_id = $_POST['turma_id'];
    $bimestre = $_POST['bimestre'];
    $nota = $_POST['nota'];
    
    try {
        // Verificar se o professor tem acesso a esta disciplina/turma
        $stmt_verificar = $db->prepare("
            SELECT id FROM professor_disciplinas 
            WHERE professor_id = ? AND disciplina_id = ? AND turma_id = ?
        ");
        $stmt_verificar->execute([$professor_id, $disciplina_id, $turma_id]);
        
        if($stmt_verificar->fetch()) {
            $stmt = $db->prepare("
                INSERT INTO notas (professor_id, estudante_id, disciplina_id, turma_id, bimestre, nota) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$professor_id, $estudante_id, $disciplina_id, $turma_id, $bimestre, $nota]);
            
            $success = 'Nota publicada com sucesso!';
        } else {
            $error = 'Você não tem permissão para publicar notas nesta disciplina/turma.';
        }
    } catch(PDOException $e) {
        $error = 'Erro ao publicar nota: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SON EDU - Professor</title>
    <link rel="stylesheet" href="css/main.css">
    <style>
        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }
        .turma-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
        }
        .disciplina-item {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            margin: 5px 0;
            border-left: 3px solid #28a745;
        }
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
        .table-notas {
            width: 100%;
            border-collapse: collapse;
        }
        .table-notas th, .table-notas td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .table-notas th {
            background: #667eea;
            color: white;
        }
        .btn-small {
            padding: 5px 10px;
            font-size: 12px;
        }
        .badge-bimestre {
            background: #17a2b8;
            color: white;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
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
                    <span>Área do Professor</span>
                </div>
            </div>
            
            <nav class="sidebar-menu">
                <a href="?acao=dashboard" class="menu-item <?php echo $acao == 'dashboard' ? 'active' : ''; ?>">
                    <i>📊</i> Dashboard
                </a>
                <a href="?acao=notas" class="menu-item <?php echo $acao == 'notas' ? 'active' : ''; ?>">
                    <i>📝</i> Publicar Notas
                </a>
                <a href="?acao=horarios" class="menu-item <?php echo $acao == 'horarios' ? 'active' : ''; ?>">
                    <i>🕐</i> Meus Horários
                </a>
                <a href="?acao=turmas" class="menu-item <?php echo $acao == 'turmas' ? 'active' : ''; ?>">
                    <i>🏫</i> Minhas Turmas
                </a>
            </nav>
        </div>

        <!-- Conteúdo Principal -->
        <div class="main-content">
            <div class="header">
                <h1>Área do Professor</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['user_nome'], 0, 1)); ?>
                    </div>
                    <span><?php echo $_SESSION['user_nome']; ?> (Professor)</span>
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

            <!-- Conteúdo Dinâmico -->
            <?php if($acao == 'dashboard'): ?>
                <!-- DASHBOARD DO PROFESSOR -->
                <div class="card-grid">
                    <div class="card stat-card">
                        <div class="stat-icon">🏫</div>
                        <div class="stat-info">
                            <h4>Turmas</h4>
                            <div class="stat-number"><?php echo count($turmas_professor); ?></div>
                        </div>
                    </div>
                    
                    <div class="card stat-card">
                        <div class="stat-icon">📚</div>
                        <div class="stat-info">
                            <h4>Disciplinas</h4>
                            <div class="stat-number"><?php echo count($disciplinas_professor); ?></div>
                        </div>
                    </div>
                    
                    <div class="card stat-card">
                        <div class="stat-icon">👨‍🎓</div>
                        <div class="stat-info">
                            <h4>Estudantes</h4>
                            <div class="stat-number">
                                <?php 
                                $total_estudantes = 0;
                                foreach($estudantes_professor as $estudantes) {
                                    $total_estudantes += count($estudantes);
                                }
                                echo $total_estudantes;
                                ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card stat-card">
                        <div class="stat-icon">📝</div>
                        <div class="stat-info">
                            <h4>Notas Publicadas</h4>
                            <div class="stat-number"><?php echo count($notas_professor); ?></div>
                        </div>
                    </div>
                </div>

                <div class="action-buttons">
                    <a href="?acao=notas" class="btn btn-primary btn-large">📝 Publicar Notas</a>
                    <a href="?acao=horarios" class="btn btn-warning btn-large">🕐 Ver Horários</a>
                    <a href="?acao=turmas" class="btn btn-success btn-large">🏫 Minhas Turmas</a>
                </div>

                <!-- Últimas Notas Publicadas -->
                <div class="card">
                    <h3>📋 Últimas Notas Publicadas</h3>
                    <?php if(empty($notas_professor)): ?>
                        <p>Nenhuma nota publicada ainda.</p>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="table-notas">
                                <thead>
                                    <tr>
                                        <th>Estudante</th>
                                        <th>Disciplina</th>
                                        <th>Turma</th>
                                        <th>Bimestre</th>
                                        <th>Nota</th>
                                        <th>Data</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach(array_slice($notas_professor, 0, 10) as $nota): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($nota['estudante_nome']); ?></td>
                                        <td><?php echo htmlspecialchars($nota['disciplina_nome']); ?></td>
                                        <td><?php echo htmlspecialchars($nota['turma_nome']); ?></td>
                                        <td><span class="badge-bimestre"><?php echo $nota['bimestre']; ?>º</span></td>
                                        <td><strong><?php echo number_format($nota['nota'], 1); ?></strong></td>
                                        <td><?php echo date('d/m/Y', strtotime($nota['created_at'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif($acao == 'notas'): ?>
                <!-- PUBLICAR NOTAS -->
                <div class="card">
                    <h2>📝 Publicar Notas</h2>
                    
                    <div class="card-grid">
                        <div class="card">
                            <h3>Publicar Nova Nota</h3>
                            <form method="POST">
                                <input type="hidden" name="action" value="publicar_nota">
                                
                                <div class="form-group">
                                    <label>Turma:</label>
                                    <select name="turma_id" id="turmaSelect" required onchange="carregarDisciplinasEEstudantes()">
                                        <option value="">Selecione a turma</option>
                                        <?php foreach($turmas_professor as $turma): ?>
                                            <option value="<?php echo $turma['id']; ?>">
                                                <?php echo $turma['nome']; ?> - <?php echo $turma['turno']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Disciplina:</label>
                                    <select name="disciplina_id" id="disciplinaSelect" required>
                                        <option value="">Selecione a disciplina</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Estudante:</label>
                                    <select name="estudante_id" id="estudanteSelect" required>
                                        <option value="">Selecione o estudante</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Bimestre:</label>
                                    <select name="bimestre" required>
                                        <option value="1">1º Bimestre</option>
                                        <option value="2">2º Bimestre</option>
                                        <option value="3">3º Bimestre</option>
                                        <option value="4">4º Bimestre</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Nota (0-20):</label>
                                    <input type="number" name="nota" min="0" max="20" step="0.1" required>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Publicar Nota</button>
                            </form>
                        </div>

                        <div class="card">
                            <h3>Notas Recentes</h3>
                            <?php if(empty($notas_professor)): ?>
                                <p>Nenhuma nota publicada ainda.</p>
                            <?php else: ?>
                                <div class="table-container">
                                    <table class="table-notas">
                                        <thead>
                                            <tr>
                                                <th>Estudante</th>
                                                <th>Disciplina</th>
                                                <th>Bimestre</th>
                                                <th>Nota</th>
                                                <th>Data</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach(array_slice($notas_professor, 0, 15) as $nota): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($nota['estudante_nome']); ?></td>
                                                <td><?php echo htmlspecialchars($nota['disciplina_nome']); ?></td>
                                                <td><span class="badge-bimestre"><?php echo $nota['bimestre']; ?>º</span></td>
                                                <td><strong><?php echo number_format($nota['nota'], 1); ?></strong></td>
                                                <td><?php echo date('d/m/Y', strtotime($nota['created_at'])); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php elseif($acao == 'horarios'): ?>
                <!-- MEUS HORÁRIOS -->
                <div class="card">
                    <h2>🕐 Meus Horários</h2>
                    
                    <?php if(empty($horarios_professor)): ?>
                        <p>Nenhum horário encontrado para suas disciplinas.</p>
                    <?php else: ?>
                        <div class="horario-grid">
                            <div class="horario-cell horario-header">Horário</div>
                            <div class="horario-cell horario-header">Segunda</div>
                            <div class="horario-cell horario-header">Terça</div>
                            <div class="horario-cell horario-header">Quarta</div>
                            <div class="horario-cell horario-header">Quinta</div>
                            <div class="horario-cell horario-header">Sexta</div>
                            
                            <?php
                            // Agrupar horários por período
                            $periodos = [];
                            foreach($horarios_professor as $aula) {
                                $periodo = $aula['inicio'] . '-' . $aula['fim'];
                                if(!isset($periodos[$periodo])) {
                                    $periodos[$periodo] = [
                                        'inicio' => $aula['inicio'],
                                        'fim' => $aula['fim'],
                                        'aulas' => []
                                    ];
                                }
                                $periodos[$periodo]['aulas'][$aula['dia']] = $aula;
                            }
                            
                            foreach($periodos as $periodo): 
                            ?>
                            <div class="horario-cell horario-header">
                                <?php echo $periodo['inicio']; ?><br><?php echo $periodo['fim']; ?>
                            </div>
                            
                            <?php 
                            $dias = ['segunda', 'terça', 'quarta', 'quinta', 'sexta'];
                            foreach($dias as $dia): 
                                $aula = $periodo['aulas'][$dia] ?? null;
                            ?>
                            <div class="horario-cell">
                                <?php if($aula): ?>
                                <div class="aula-item">
                                    <strong><?php echo $aula['disciplina']; ?></strong><br>
                                    <?php echo $aula['turma']; ?><br>
                                    <?php echo $aula['sala']; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Lista detalhada -->
                        <div style="margin-top: 20px;">
                            <h3>Detalhes dos Horários</h3>
                            <div class="table-container">
                                <table class="table-notas">
                                    <thead>
                                        <tr>
                                            <th>Dia</th>
                                            <th>Horário</th>
                                            <th>Disciplina</th>
                                            <th>Turma</th>
                                            <th>Sala</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($horarios_professor as $aula): ?>
                                        <tr>
                                            <td><strong><?php echo ucfirst($aula['dia']); ?></strong></td>
                                            <td><?php echo $aula['inicio']; ?> - <?php echo $aula['fim']; ?></td>
                                            <td><?php echo $aula['disciplina']; ?></td>
                                            <td><?php echo $aula['turma']; ?> (<?php echo $aula['turno']; ?>)</td>
                                            <td><?php echo $aula['sala']; ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif($acao == 'turmas'): ?>
                <!-- MINHAS TURMAS -->
                <div class="card">
                    <h2>🏫 Minhas Turmas e Disciplinas</h2>
                    
                    <?php if(empty($turmas_professor)): ?>
                        <p>Você não está associado a nenhuma turma no momento.</p>
                    <?php else: ?>
                        <div class="card-grid">
                            <?php foreach($turmas_professor as $turma): ?>
                            <div class="turma-card">
                                <h3><?php echo $turma['nome']; ?> - <?php echo $turma['turno']; ?></h3>
                                
                                <h4>Disciplinas:</h4>
                                <?php foreach($turma['disciplinas'] as $disciplina): ?>
                                <div class="disciplina-item">
                                    <strong><?php echo $disciplina['nome']; ?></strong>
                                </div>
                                <?php endforeach; ?>
                                
                                <h4 style="margin-top: 15px;">Estudantes (<?php echo count($estudantes_professor[$turma['id']]); ?>):</h4>
                                <div style="max-height: 200px; overflow-y: auto;">
                                    <table class="table-notas">
                                        <thead>
                                            <tr>
                                                <th>Código</th>
                                                <th>Nome</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($estudantes_professor[$turma['id']] as $estudante): ?>
                                            <tr>
                                                <td><code><?php echo $estudante['codigo_estudante']; ?></code></td>
                                                <td><?php echo htmlspecialchars($estudante['nome']); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            <?php endif; ?>
        </div>
    </div>

    <script>
    // Carregar disciplinas e estudantes baseado na turma selecionada
    function carregarDisciplinasEEstudantes() {
        const turmaId = document.getElementById('turmaSelect').value;
        const disciplinaSelect = document.getElementById('disciplinaSelect');
        const estudanteSelect = document.getElementById('estudanteSelect');
        
        // Limpar selects
        disciplinaSelect.innerHTML = '<option value="">Selecione a disciplina</option>';
        estudanteSelect.innerHTML = '<option value="">Selecione o estudante</option>';
        
        if (!turmaId) return;
        
        // Dados das turmas do professor (seriam carregados via AJAX em produção)
        const turmasData = <?php echo json_encode($turmas_professor); ?>;
        const estudantesData = <?php echo json_encode($estudantes_professor); ?>;
        
        // Carregar disciplinas
        if (turmasData[turmaId]) {
            turmasData[turmaId].disciplinas.forEach(disciplina => {
                const option = document.createElement('option');
                option.value = disciplina.id;
                option.textContent = disciplina.nome;
                disciplinaSelect.appendChild(option);
            });
        }
        
        // Carregar estudantes
        if (estudantesData[turmaId]) {
            estudantesData[turmaId].forEach(estudante => {
                const option = document.createElement('option');
                option.value = estudante.id;
                option.textContent = estudante.nome + ' (' + estudante.codigo_estudante + ')';
                estudanteSelect.appendChild(option);
            });
        }
    }
    </script>
</body>
</html>