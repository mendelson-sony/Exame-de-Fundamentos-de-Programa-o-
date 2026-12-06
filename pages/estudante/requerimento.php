<div class="card">
    <h3>📨 Meus Requerimentos</h3>

    <!-- Formulário de Novo Requerimento -->
    <div class="card">
        <h4>➕ Novo Requerimento</h4>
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

        <form method="POST">
            <input type="hidden" name="action" value="novo_requerimento">
            
            <div class="form-group">
                <label>Tipo de Requerimento:</label>
                <select name="tipo" required onchange="mostrarCamposAdicionais(this.value)">
                    <option value="">Selecione o tipo</option>
                    <option value="prazo_extra">Prazo Extra para Pagamento</option>
                    <option value="revisao_nota">Revisão de Nota</option>
                    <option value="justificativa_falta">Justificativa de Falta</option>
                    <option value="outro">Outro</option>
                </select>
            </div>
            
            <div id="campo-dias" class="form-group" style="display: none;">
                <label>Dias Solicitados:</label>
                <input type="number" name="dias_solicitados" min="1" max="30" placeholder="Número de dias extras">
                <small style="color: #666;">Máximo 30 dias</small>
            </div>
            
            <div class="form-group">
                <label>Descrição/Motivo:</label>
                <textarea name="descricao" rows="4" required 
                          placeholder="Descreva detalhadamente o motivo do seu requerimento..."></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">📨 Enviar Requerimento</button>
        </form>
    </div>

    <!-- Lista de Requerimentos Existentes -->
    <div class="card">
        <h4>📋 Meus Requerimentos Enviados</h4>
        
        <?php if(count($requerimentos) > 0): ?>
            <?php foreach($requerimentos as $requerimento): 
                $classe_status = '';
                $icone_status = '';
                switch($requerimento['status']) {
                    case 'aprovado':
                        $classe_status = 'aprovado';
                        $icone_status = '✅';
                        break;
                    case 'recusado':
                        $classe_status = 'recusado';
                        $icone_status = '❌';
                        break;
                    default:
                        $classe_status = 'pendente';
                        $icone_status = '⏳';
                }
            ?>
            <div class="requerimento-card <?php echo $classe_status; ?>">
                <div style="display: flex; justify-content: between; align-items: start; margin-bottom: 10px;">
                    <div>
                        <strong><?php echo $requerimento['tipo']; ?></strong>
                        <?php if($requerimento['dias_solicitados']): ?>
                            <br><small>Dias solicitados: <?php echo $requerimento['dias_solicitados']; ?> dias</small>
                        <?php endif; ?>
                    </div>
                    <div style="text-align: right;">
                        <span class="badge <?php echo $requerimento['status'] == 'aprovado' ? 'badge-success' : 
                                            ($requerimento['status'] == 'recusado' ? 'badge-danger' : 'badge-warning'); ?>">
                            <?php echo $icone_status; ?> <?php echo ucfirst($requerimento['status']); ?>
                        </span>
                        <br>
                        <small style="color: #666;"><?php echo date('d/m/Y H:i', strtotime($requerimento['created_at'])); ?></small>
                    </div>
                </div>
                
                <div style="margin-bottom: 10px;">
                    <strong>Descrição:</strong><br>
                    <?php echo nl2br(htmlspecialchars($requerimento['descricao'])); ?>
                </div>
                
                <?php if($requerimento['resposta_admin']): ?>
                    <div style="background: #f8f9fa; padding: 10px; border-radius: 5px; margin-top: 10px;">
                        <strong>Resposta da Administração:</strong><br>
                        <?php echo nl2br(htmlspecialchars($requerimento['resposta_admin'])); ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align: center; color: #666; font-style: italic; padding: 40px;">
                Nenhum requerimento enviado.
            </p>
        <?php endif; ?>
    </div>
</div>

<script>
function mostrarCamposAdicionais(tipo) {
    const campoDias = document.getElementById('campo-dias');
    
    if (tipo === 'prazo_extra') {
        campoDias.style.display = 'block';
    } else {
        campoDias.style.display = 'none';
    }
}
</script>