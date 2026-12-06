<div class="card">
    <h3>🕒 Meus Horários</h3>
    
    <?php if($estudante['turma_nome']): ?>
        <div class="card">
            <h4>Horário da Turma: <?php echo $estudante['turma_nome']; ?></h4>
            <p style="color: #666; margin-bottom: 20px;">
                Turno: <?php echo $estudante['turma_turno']; ?>
            </p>
            
            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px;">
                <p style="text-align: center; color: #666; font-style: italic;">
                    Horários serão disponibilizados em breve pela administração.
                </p>
            </div>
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