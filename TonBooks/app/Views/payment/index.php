<?php
/** @var \TonBooks\Models\Order $order */
/** @var string $storeAddress */
/** @var string $qrDataUri */
?>
<div class="container">
    <div class="payment-layout">

        <!-- Sucesso (oculto até confirmação) -->
        <div id="payment-success" style="display:none;">
            <div class="card payment-success-wrap">
                <div class="payment-success-icon"><?= icon('check-circle', 'icon icon-2xl') ?></div>
                <p class="payment-success-title">Pagamento confirmado!</p>
                <p style="color:var(--text-muted);margin-top:var(--space-sm);font-size:.9rem;">
                    Redirecionando para sua biblioteca…
                </p>
            </div>
        </div>

        <div id="payment-pending-area">

            <!-- Cabeçalho -->
            <div class="page-header" style="text-align:center;margin-bottom:var(--space-lg);">
                <h1 class="page-title">Finalizar Pagamento</h1>
                <p class="page-subtitle" style="margin:0 auto;">
                    Pedido: <strong style="color:var(--ton-blue-light);font-family:var(--font-mono);"><?= htmlspecialchars($order->commentKey) ?></strong>
                </p>
            </div>

            <!-- Card principal: timer + valor + QR -->
            <div class="payment-card payment-main-card">

                <!-- Timer -->
                <div class="payment-section">
                    <p class="payment-label">Tempo restante para pagar</p>
                    <div class="payment-timer-wrap">
                        <div class="payment-timer" id="payment-timer">15:00</div>
                        <div class="timer-bar-wrap">
                            <div class="timer-bar" id="timer-bar" style="width:100%;"></div>
                        </div>
                    </div>
                </div>

                <!-- Valor -->
                <div class="payment-section" style="text-align:center;">
                    <p class="payment-label">Valor a pagar</p>
                    <div class="payment-amount"><?= number_format($order->totalTon, 4) ?> TON</div>
                    <div class="payment-amount-usd">≈ US$ <?= number_format($order->totalUsd, 2) ?></div>
                </div>

                <!-- QR Code -->
                <?php if ($qrDataUri): ?>
                    <div class="payment-section" style="text-align:center;">
                        <p class="payment-label" style="margin-bottom:var(--space-md);">Escaneie com o Tonkeeper</p>
                        <div class="qr-container">
                            <img src="<?= htmlspecialchars($qrDataUri) ?>" alt="QR Code para pagamento TON" width="180" height="180">
                        </div>
                    </div>
                <?php endif; ?>

            </div>

            <!-- Card: endereço + comentário -->
            <div class="payment-card">

                <div class="payment-section">
                    <p class="payment-label">Endereço da loja TON</p>
                    <div class="payment-address-box">
                        <span class="payment-address-text" id="store-address"><?= htmlspecialchars($storeAddress) ?></span>
                        <button class="btn-icon" id="btn-copy-addr" title="Copiar endereço">
                            <?= icon('copy', 'icon icon-sm') ?>
                        </button>
                    </div>
                </div>

                <div class="payment-section">
                    <p class="payment-label">Comentário obrigatório no Tonkeeper</p>
                    <div class="payment-comment" id="comment-key"><?= htmlspecialchars($order->commentKey) ?></div>
                    <p class="payment-comment-note">Cole este código exatamente no campo "Comentário / Memo" — sem ele o pagamento não é detectado automaticamente.</p>
                    <button class="btn btn-ghost btn-full" id="btn-copy-comment" style="margin-top:var(--space-md);">
                        <?= icon('copy', 'icon icon-sm') ?> Copiar código do pedido
                    </button>
                </div>

            </div>

            <!-- Card: passo a passo -->
            <div class="payment-card">
                <div class="payment-section">
                    <p class="payment-label" style="margin-bottom:var(--space-md);">Como pagar</p>
                    <div class="payment-steps">
                        <div class="payment-step">
                            <span class="step-num">1</span>
                            <span>Abra o <strong>Tonkeeper</strong> e toque em <strong>Enviar</strong></span>
                        </div>
                        <div class="payment-step">
                            <span class="step-num">2</span>
                            <span>Cole o <strong>endereço da loja</strong> no campo de destinatário</span>
                        </div>
                        <div class="payment-step">
                            <span class="step-num">3</span>
                            <span>Digite o valor: <strong style="color:var(--ton-blue-light);"><?= number_format($order->totalTon, 4) ?> TON</strong></span>
                        </div>
                        <div class="payment-step">
                            <span class="step-num">4</span>
                            <span>No campo <strong>Comentário / Memo</strong>, cole: <strong style="color:var(--warning);font-family:var(--font-mono);"><?= htmlspecialchars($order->commentKey) ?></strong></span>
                        </div>
                        <div class="payment-step">
                            <span class="step-num">5</span>
                            <span>Confirme o envio e aguarde a detecção automática (até 30s)</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="alert alert-info">
                A página verifica o pagamento automaticamente a cada 10 segundos. Não feche esta aba após enviar.
            </div>

        </div>
    </div>
</div>

<script id="payment-data" type="application/json">
{
    "orderId":    <?= (int) $order->id ?>,
    "expiresAt":  <?= (int) $order->expiresAt ?>,
    "commentKey": "<?= htmlspecialchars($order->commentKey, ENT_QUOTES) ?>"
}
</script>

<div class="toast-container" id="toast-container"></div>
