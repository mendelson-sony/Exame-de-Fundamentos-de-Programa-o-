<?php
// Agrupar notas por disciplina
$notas_por_disciplina = [];
foreach($notas as $nota) {
    $disciplina = $nota['disciplina'];
    if (!isset($notas_por_disciplina[$disciplina])) {
        $notas_por_disciplina[$disciplina] = [];
    }
    $notas_por_disciplina[$disciplina][$nota['bimestre']] = $nota['nota'];
}

// Calcular médias
$medias_finais = [];
foreach($notas_por_disciplina as $disciplina => $notas_bimestre) {
    $soma = array_sum($notas_bimestre);
    $quantidade = count($notas_bimestre);
    $medias_finais[$disciplina] = $quantidade > 0 ? $soma / $quantidade : 0;
}
?>

<div class="card">
    <h3>📝 Boletim Escolar</h3>
    
    <?php if(count($notas) > 0): ?>
        <div class="table-container">
            <table class="table-notas">
                <thead>
                    <tr>
                        <th>Disciplina</th>
                        <th>1º Bim</th>
                        <th>2º Bim</th>
                        <th>3º Bim</th>
                        <th>4º Bim</th>
                        <th>Média Final</th>
                        <th>Situação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($notas_por_disciplina as $disciplina => $notas_bimestre): 
                        $media = $medias_finais[$disciplina];
                        $situacao = $media >= 6 ? 'Aprovado' : ($media >= 4 ? 'Recuperação' : 'Reprovado');
                        $cor_situacao = $media >= 6 ? '#28a745' : ($media >= 4 ? '#ffc107' : '#dc3545');
                    ?>
                    <tr>
                        <td style="text-align: left;"><strong><?php echo $disciplina; ?></strong></td>
                        <?php for ($bimestre = 1; $bimestre <= 4; $bimestre++): ?>
                        <td>
                            <?php echo isset($notas_bimestre[$bimestre]) ? number_format($notas_bimestre[$bimestre], 1, ',', '.') : '-'; ?>
                        </td>
                        <?php endfor; ?>
                        <td class="media-final" style="color: <?php echo $cor_situacao; ?>;">
                            <?php echo number_format($media, 1, ',', '.'); ?>
                        </td>
                        <td style="color: <?php echo $cor_situacao; ?>;">
                            <strong><?php echo $situacao; ?></strong>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Estatísticas -->
        <div class="card-grid" style="margin-top: 20px;">
            <div class="card">
                <h4>📊 Estatísticas</h4>
                <?php
                $total_disciplinas = count($notas_por_disciplina);
                $aprovadas = array_filter($medias_finais, function($media) { return $media >= 6; });
                $recuperacao = array_filter($medias_finais, function($media) { return $media >= 4 && $media < 6; });
                $reprovadas = array_filter($medias_finais, function($media) { return $media < 4; });
                ?>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <div style="display: flex; justify-content: space-between;">
                        <span>Disciplinas:</span>
                        <strong><?php echo $total_disciplinas; ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>Aprovadas:</span>
                        <strong style="color: #28a745;"><?php echo count($aprovadas); ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>Recuperação:</span>
                        <strong style="color: #ffc107;"><?php echo count($recuperacao); ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>Reprovadas:</span>
                        <strong style="color: #dc3545;"><?php echo count($reprovadas); ?></strong>
                    </div>
                </div>
            </div>

            <div class="card">
                <h4>🎯 Média Geral</h4>
                <?php
                $media_geral = $total_disciplinas > 0 ? array_sum($medias_finais) / $total_disciplinas : 0;
                $situacao_geral = $media_geral >= 6 ? 'Aprovado' : ($media_geral >= 4 ? 'Recuperação' : 'Reprovado');
                $cor_geral = $media_geral >= 6 ? '#28a745' : ($media_geral >= 4 ? '#ffc107' : '#dc3545');
                ?>
                <div style="text-align: center; padding: 20px;">
                    <div style="font-size: 36px; font-weight: bold; color: <?php echo $cor_geral; ?>;">
                        <?php echo number_format($media_geral, 1, ',', '.'); ?>
                    </div>
                    <div style="font-size: 18px; color: <?php echo $cor_geral; ?>; margin-top: 10px;">
                        <?php echo $situacao_geral; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <p style="text-align: center; color: #666; font-style: italic; padding: 40px;">
            Nenhuma nota registrada no sistema.
        </p>
    <?php endif; ?>
</div>