<?php
$ano_atual = date('Y');
$mes_atual = date('n');
$meses = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];

// Calcular totais
$total_pago = 0;
$total_pendente = 0;
$meses_pagos = 0;
$meses_pendentes = 0;

foreach($pagamentos as $pagamento) {
    if($pagamento['status'] == 'pago') {
        $total_pago += $pagamento['valor'];
        $meses_pagos++;
    } else {
        $total_pendente += $pagamento['valor'];
        $meses_pendentes++;
    }
}

// Verificar multas e vencimentos
$hoje = new DateTime();
$vencimento = 5; // Dia do vencimento
$multa_dia = 2.00; // Multa por dia de atraso
?>

<div class="card">
    <h3>💰 Controle de Mensalidades - <?php echo $ano_atual; ?></h3>
    
    <!-- Alertas e Avisos -->
    <div style="margin-bottom: 20px;">
        <?php
        // Verificar se há pagamentos em atraso
        $pagamentos_em_atraso = array_filter($pagamentos, function($pagamento) use ($hoje) {
            if ($pagamento['status'] == 'pendente') {
                $mes_pagamento = explode(' ', $pagamento['mes'])[0];
                $mes_numero = array_search($mes_pagamento, $meses);
                $vencimento = new DateTime($ano_atual . '-' . $mes_numero . '-05');
                return $hoje > $vencimento;
            }
            return false;
        });

        if (count($pagamentos_em_atraso) > 0): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                <strong>⚠️ ATENÇÃO:</strong> Você tem <?php echo count($pagamentos_em_atraso); ?> pagamento(s) em atraso. 
                Multa de mzn <?php echo number_format($multa_dia, 2, ',', '.'); ?> por dia.
            </div>
        <?php endif; ?>

        <!-- Aviso do próximo vencimento -->
        <?php
        $proximo_mes = $mes_atual + 1 > 12 ? 1 : $mes_atual + 1;
        $proximo_ano = $mes_atual + 1 > 12 ? $ano_atual + 1 : $ano_atual;
        $vencimento_proximo = new DateTime($proximo_ano . '-' . $proximo_mes . '-05');
        $dias_para_vencer = $hoje->diff($vencimento_proximo)->days;
        
        if ($dias_para_vencer <= 7): ?>
            <div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                <strong>📅 Lembrete:</strong> Próximo vencimento em <?php echo $dias_para_vencer; ?> dias 
                (<?php echo $meses[$proximo_mes] . ' ' . $proximo_ano; ?>)
            </div>
        <?php endif; ?>
    </div>

    <!-- Calendário Visual de Pagamentos -->
    <div class="card">
        <h4>📅 Calendário de Pagamentos <?php echo $ano_atual; ?></h4>
        <div class="calendario-pagamentos">
            <?php for ($mes = 1; $mes <= 12; $mes++): 
                $mes_nome = $meses[$mes];
                $mes_completo = $mes_nome . ' ' . $ano_atual;
                
                // Verificar status do pagamento
                $status = 'pendente';
                $valor_mes = 4600.00; // Valor padrão da mensalidade
                $multa = 0;
                
                foreach($pagamentos as $pagamento) {
                    if ($pagamento['mes'] == $mes_completo) {
                        $status = $pagamento['status'];
                        $valor_mes = $pagamento['valor'];
                        break;
                    }
                }
                
                // Calcular multa se estiver em atraso
                $vencimento_mes = new DateTime($ano_atual . '-' . $mes . '-05');
                if ($status == 'pendente' && $hoje > $vencimento_mes) {
                    $dias_atraso = $hoje->diff($vencimento_mes)->days;
                    $multa = $dias_atraso * $multa_dia;
                    $valor_mes += $multa;
                }
                
                // Determinar classe CSS
                $classe_mes = 'mes-pendente';
                if ($status == 'pago') {
                    $classe_mes = 'mes-pago';
                } else if ($multa > 0) {
                    $classe_mes = 'mes-aviso';
                } else if ($mes == $mes_atual) {
                    $classe_mes = 'mes-proximo';
                }
            ?>
            <div class="mes-pagamento <?php echo $classe_mes; ?>" 
                 onclick="verDetalhesMes('<?php echo $mes_nome; ?>', <?php echo $valor_mes; ?>, '<?php echo $status; ?>', <?php echo $multa; ?>)">
                <div style="font-weight: bold;"><?php echo substr($mes_nome, 0, 3); ?></div>
                <div style="font-size: 12px; margin-top: 5px;">
                    <?php if ($status == 'pago'): ?>
                        ✅ Pago
                    <?php else: ?>
                        Mzn<?php echo number_format($valor_mes, 2, ',', '.'); ?>
                        <?php if ($multa > 0): ?>
                            <br> <small>(+<?php echo number_format($multa, 2, ',', '.'); ) </small>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php endfor; ?>
        </div>
        
        <!-- Legenda -->
        <div style="display: flex; gap: 15px; margin-top: 15px; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 5px;">
                <div class="mes-pago" style="width: 15px; height: 15px;"></div>
                <small>Pago</small>
            </div>
            <div style="display: flex; align-items: center; gap: 5px;">
                <div class="mes-pendente" style="width: 15px; height: 15px;"></div>
                <small>Pendente</small>
            </div>
            <div style="display: flex; align-items: center; gap: 5px;">
                <div class="mes-proximo" style="width: 15px; height: 15px;"></div>
                <small>Este Mês</small>
            </div>
            <div style="display: flex; align-items: center; gap: 5px;">
                <div class="mes-aviso" style="width: 15px; height: 15px;"></div>
                <small>Com Multa</small>
            </div>
        </div>
    </div>

    <!-- Resumo Financeiro -->
    <div class="card-grid">
        <div class="card">
            <h4>📊 Resumo Financeiro</h4>
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <div style="display: flex; justify-content: space-between;">
                    <span>Meses Pagos:</span>
                    <strong style="color: #28a745;"><?php echo $meses_pagos; ?>/12</strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>Total Pago:</span>
                    <strong style="color: #28a745;">R$ <?php echo number_format($total_pago, 2, ',', '.'); ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>Total Pendente:</span>
                    <strong style="color: #dc3545;">R$ <?php echo number_format($total_pendente, 2, ',', '.'); ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>Status:</span>
                    <strong style="color: <?php echo $meses_pendentes == 0 ? '#28a745' : '#dc3545'; ?>;">
                        <?php echo $meses_pendentes == 0 ? 'Em Dia' : 'Em Atraso'; ?>
                    </strong>
                </div>
            </div>
        </div>

        <div class="card">
            <h4>🚀 Ações Rápidas</h4>
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <a href="?acao=requerimentos" class="btn btn-primary">
                    📨 Solicitar Prazo Extra
                </a>
                <button class="btn btn-success" onclick="imprimirComprovantes()">
                    🖨️ Imprimir Comprovantes
                </button>
                <button class="btn btn-info" onclick="verHistoricoCompleto()">
                    📋 Histórico Completo
                </button>
            </div>
        </div>
    </div>

    <!-- Tabela Detalhada -->
    <div class="card">
        <h4>📋 Detalhamento dos Pagamentos</h4>
        <?php if(count($pagamentos) > 0): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mês/Ano</th>
                            <th>Valor Original</th>
                            <th>Multa</th>
                            <th>Valor Total</th>
                            <th>Status</th>
                            <th>Vencimento</th>
                            <th>Data Pagamento</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pagamentos as $pagamento): 
                            $mes_pagamento = explode(' ', $pagamento['mes'])[0];
                            $ano_pagamento = explode(' ', $pagamento['mes'])[1] ?? $ano_atual;
                            $mes_numero = array_search($mes_pagamento, $meses);
                            $vencimento = new DateTime($ano_pagamento . '-' . $mes_numero . '-05');
                            $multa = 0;
                            
                            if ($pagamento['status'] == 'pendente' && $hoje > $vencimento) {
                                $dias_atraso = $hoje->diff($vencimento)->days;
                                $multa = $dias_atraso * $multa_dia;
                            }
                        ?>
                        <tr>
                            <td><?php echo $pagamento['mes']; ?></td>
                            <td>R$ <?php echo number_format($pagamento['valor'], 2, ',', '.'); ?></td>
                            <td>
                                <?php if ($multa > 0): ?>
                                    <span style="color: #dc3545;">
                                        MZN <?php echo number_format($multa, 2, ',', '.'); ?>
                                    </span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong>R$ <?php echo number_format($pagamento['valor'] + $multa, 2, ',', '.'); ?></strong>
                            </td>
                            <td>
                                <span class="badge <?php echo $pagamento['status'] == 'pago' ? 'badge-success' : 'badge-danger'; ?>">
                                    <?php echo ucfirst($pagamento['status']); ?>
                                </span>
                            </td>
                            <td><?php echo $vencimento->format('d/m/Y'); ?></td>
                            <td>
                                <?php echo $pagamento['data_pagamento'] ? date('d/m/Y', strtotime($pagamento['data_pagamento'])) : '-'; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align: center; color: #666; font-style: italic; padding: 40px;">
                Nenhum pagamento registrado.
            </p>
        <?php endif; ?>
    </div>
</div>

<script>
function verDetalhesMes(mes, valor, status, multa) {
    let mensagem = `Detalhes de ${mes}:\n`;
    mensagem += `Valor: MZN ${valor.toFixed(2).replace('.', ',')}\n`;
    mensagem += `Status: ${status}\n`;
    if (multa > 0) {
        mensagem += `Multa: MZN ${multa.toFixed(2).replace('.', ',')}\n`;
    }
    
    if (status === 'pendente') {
        mensagem += '\nDeseja solicitar prazo extra?';
        if (confirm(mensagem)) {
            window.location.href = '?acao=requerimentos&tipo=prazo_extra&mes=' + mes;
        }
    } else {
        alert(mensagem);
    }
}

function imprimirComprovantes() {
    alert('Funcionalidade de impressão será implementada');
    // Aqui você pode implementar a geração de PDF
}

function verHistoricoCompleto() {
    // Rolagem para a tabela detalhada
    document.querySelector('.table-container').scrollIntoView({ 
        behavior: 'smooth' 
    });
}
</script>