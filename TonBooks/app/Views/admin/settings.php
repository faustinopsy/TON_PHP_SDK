<?php
/** Admin settings placeholder */
?>
<div class="page-header">
    <h1 class="page-title">Configurações</h1>
</div>

<div class="card">
    <h3 style="margin-bottom:1rem;">Variáveis de ambiente</h3>
    <table class="orders-table">
        <thead><tr><th>Variável</th><th>Valor atual</th></tr></thead>
        <tbody>
            <?php
            $vars = ['APP_ENV','TON_NETWORK','TON_STORE_ADDRESS','MAIL_HOST','DB_DRIVER'];
            foreach ($vars as $var): ?>
                <tr>
                    <td><code><?= htmlspecialchars($var) ?></code></td>
                    <td><?= htmlspecialchars($_ENV[$var] ?? '— não definido —') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p style="margin-top:1rem;color:var(--text-muted);font-size:.85rem;">Para alterar, edite o arquivo <code>.env</code> e reinicie o servidor.</p>
</div>
