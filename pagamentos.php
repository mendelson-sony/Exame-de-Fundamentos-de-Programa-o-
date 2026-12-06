<?php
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

// Marcar todos os meses como pagos
if(isset($_POST['action']) && $_POST['action'] == 'marcar_todos_pagos') {
    $usuario_id = $_POST['usuario_id'];
    $ano = $_POST['ano'];
    
    $meses = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 
              'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
    
    try {
        foreach($meses as $mes) {
            // Verificar se já existe pagamento para este mês/ano
            $stmt = $db->prepare("
                SELECT id FROM pagamentos 
                WHERE usuario_id = ? AND mes = ? 
                LIMIT 1
            ");
            $stmt->execute([$usuario_id, $mes . ' ' . $ano]);
            
            if(!$stmt->fetch()) {
                // Inserir novo pagamento
                $stmt = $db->prepare("
                    INSERT INTO pagamentos (usuario_id, mes, valor, status) 
                    VALUES (?, ?, 250.00, 'pago')
                ");
                $stmt->execute([$usuario_id, $mes . ' ' . $ano]);
            }
        }
        
        $success = 'Todos os meses de ' . $ano . ' marcados como pagos!';
    } catch(PDOException $e) {
        $error = 'Erro ao marcar pagamentos: ' . $e->getMessage();
    }
}

// Buscar estudantes
$stmt = $db->query("SELECT * FROM usuarios WHERE nivel_acesso = 1 ORDER BY nome");
$estudantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar pagamentos
$stmt = $db->query("
    SELECT p.*, u.nome as estudante_nome 
    FROM pagamentos p 
    JOIN usuarios u ON p.usuario_id = u.id 
    ORDER BY p.created_at DESC
");
$pagamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ano atual para o controle
$ano_atual = date('Y');
$meses = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 
          'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
?>

<div class="card">
    <h3>💰 Controle de Pagamentos Mensais</h3>
    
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

    <!-- Abas de Navegação -->
    <div style="display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid #f0f0f0;">
        <button onclick="showTab('registrar')" class="btn-tab active">➕ Registrar Pagamento</button>
        <button onclick="showTab('controle')" class="btn-tab">📊 Controle Mensal</button>
        <button onclick="showTab('historico')" class="btn-tab">📋 Histórico</button>
    </div>

    <!-- Aba 1: Registrar Pagamento -->
    <div id="tab-registrar" class="tab-content active">
        <div class="card-grid">
            <div class="card">
                <h4>➕ Registrar Pagamento Individual</h4>
                <form method="POST">
                    <input type="hidden" name="action" value="registrar_pagamento">
                    
                    <div class="form-group">
                        <label>Estudante:</label>
                        <select name="usuario_id" required>
                            <option value="">Selecione um estudante</option>
                            <?php foreach($estudantes as $estudante): ?>
                                <option value="<?php echo $estudante['id']; ?>">
                                    <?php echo $estudante['nome']; ?> - <?php echo $estudante['email']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Mês de Referência:</label>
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
                        <input type="number" name="valor" step="0.01" value="250.00" required>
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
                <h4>🎯 Marcar Todos os Meses como Pagos</h4>
                <form method="POST">
                    <input type="hidden" name="action" value="marcar_todos_pagos">
                    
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
                        <label>Ano:</label>
                        <select name="ano" required>
                            <option value="<?php echo $ano_atual; ?>" selected><?php echo $ano_atual; ?></option>
                            <option value="<?php echo $ano_atual - 1; ?>"><?php echo $ano_atual - 1; ?></option>
                            <option value="<?php echo $ano_atual + 1; ?>"><?php echo $ano_atual + 1; ?></option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-success">✅ Marcar Todos como Pagos</button>
                    <small style="display: block; margin-top: 10px; color: #666;">
                        Valor padrão: R$ 250,00 por mês
                    </small>
                </form>
            </div>
        </div>
    </div>

    <!-- Aba 2: Controle Mensal -->
    <div id="tab-controle" class="tab-content">
        <div class="card">
            <h4>📊 Controle de Pagamentos por Estudante - Ano <?php echo $ano_atual; ?></h4>
            
            <div class="form-group" style="max-width: 200px; margin-bottom: 20px;">
                <label>Filtrar por Estudante:</label>
                <select onchange="filtrarEstudante(this.value)">
                    <option value="">Todos os estudantes</option>
                    <?php foreach($estudantes as $estudante): ?>
                        <option value="<?php echo $estudante['id']; ?>">
                            <?php echo $estudante['nome']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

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
                        <?php foreach($estudantes as $estudante): ?>
                        <tr class="estudante-row" data-estudante="<?php echo $estudante['id']; ?>">
                            <td>
                                <strong><?php echo htmlspecialchars($estudante['nome']); ?></strong>
                                <br>
                                <small style="color: #666;"><?php echo $estudante['email']; ?></small>
                            </td>
                            <?php
                            $total_pagos = 0;
                            foreach($meses as $mes):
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
                                <div class="status-mes 
                                    <?php echo $status == 'pago' ? 'pago' : 'pendente'; ?>" 
                                    onclick="registrarPagamentoRapido(<?php echo $estudante['id']; ?>, '<?php echo $mes_completo; ?>')"
                                    title="<?php echo $mes_completo; ?> - <?php echo $status == 'pago' ? 'Pago' : 'Pendente'; ?>">
                                    <?php echo $status == 'pago' ? '✅' : '❌'; ?>
                                </div>
                            </td>
                            <?php endforeach; ?>
                            <td style="text-align: center;">
                                <div class="total-pagos">
                                    <strong><?php echo $total_pagos; ?>/12</strong>
                                    <br>
                                    <small style="color: <?php echo $total_pagos == 12 ? '#28a745' : '#dc3545'; ?>;">
                                        <?php echo number_format(($total_pagos / 12) * 100, 0); ?>%
                                    </small>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 20px; display: flex; gap: 15px; align-items: center;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div style="width: 20px; height: 20px; background: #28a745; border-radius: 4px;"></div>
                    <span>Pago</span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div style="width: 20px; height: 20px; background: #dc3545; border-radius: 4px;"></div>
                    <span>Pendente</span>
                </div>
                <div style="margin-left: auto;">
                    <small>Clique em um mês para registrar pagamento rápido</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Aba 3: Histórico -->
    <div id="tab-historico" class="tab-content">
        <div class="card">
            <h4>📋 Histórico Completo de Pagamentos</h4>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Estudante</th>
                            <th>Mês</th>
                            <th>Valor</th>
                            <th>Status</th>
                            <th>Data Registro</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pagamentos as $pagamento): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($pagamento['estudante_nome']); ?></td>
                            <td><?php echo $pagamento['mes']; ?></td>
                            <td>R$ <?php echo number_format($pagamento['valor'], 2, ',', '.'); ?></td>
                            <td>
                                <span class="badge <?php echo $pagamento['status'] == 'pago' ? 'badge-success' : 'badge-danger'; ?>">
                                    <?php echo ucfirst($pagamento['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($pagamento['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-danger" 
                                        onclick="excluirPagamento(<?php echo $pagamento['id']; ?>)">
                                    🗑️ Excluir
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
/* Estilos para as abas */
.btn-tab {
    padding: 10px 20px;
    border: none;
    background: #f8f9fa;
    border-radius: 5px 5px 0 0;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-tab.active {
    background: #667eea;
    color: white;
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
}

/* Estilos para o controle mensal */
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

.status-mes.pago {
    background: #d4edda;
    color: #155724;
}

.status-mes.pendente {
    background: #f8d7da;
    color: #721c24;
}

.status-mes:hover {
    transform: scale(1.1);
}

.estudante-row:hover {
    background: #f8f9fa;
}

.total-pagos {
    padding: 5px 10px;
    border-radius: 5px;
    background: #f8f9fa;
}
</style>

<script>
// Controle das abas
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

// Filtrar estudante na tabela
function filtrarEstudante(estudanteId) {
    const rows = document.querySelectorAll('.estudante-row');
    rows.forEach(row => {
        if (!estudanteId || row.getAttribute('data-estudante') == estudanteId) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Registro rápido de pagamento
function registrarPagamentoRapido(usuarioId, mes) {
    if (confirm(`Deseja marcar ${mes} como PAGO?`)) {
        // Criar formulário dinâmico
        const form = document.createElement('form');
        form.method = 'POST';
        form.style.display = 'none';
        
        const action = document.createElement('input');
        action.name = 'action';
        action.value = 'registrar_pagamento';
        form.appendChild(action);
        
        const userId = document.createElement('input');
        userId.name = 'usuario_id';
        userId.value = usuarioId;
        form.appendChild(userId);
        
        const mesInput = document.createElement('input');
        mesInput.name = 'mes';
        mesInput.value = mes;
        form.appendChild(mesInput);
        
        const valor = document.createElement('input');
        valor.name = 'valor';
        valor.value = '4600.00';
        form.appendChild(valor);
        
        const status = document.createElement('input');
        status.name = 'status';
        status.value = 'pago';
        form.appendChild(status);
        
        document.body.appendChild(form);
        form.submit();
    }
}

// Excluir pagamento
function excluirPagamento(pagamentoId) {
    if (confirm('Tem certeza que deseja excluir este pagamento?')) {
        // Aqui você pode implementar a exclusão via AJAX ou form
        alert('Funcionalidade de exclusão será implementada');
    }
}
</script>