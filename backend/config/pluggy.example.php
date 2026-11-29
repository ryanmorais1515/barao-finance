<?php
/**
 * Modelo do config do Meu Pluggy. Copie para pluggy.php (fora do git) e preencha.
 * Com pluggy.php preenchido, a sincronização usa o Meu Pluggy no lugar da Pierre.
 *
 * Client ID e Client Secret: dashboard.pluggy.ai → aplicação → credenciais.
 * PLUGGY_ITEMS: o itemId de cada banco conectado na aplicação (dashboard) => nome do banco
 * como deve aparecer no app (use o mesmo nome de antes: Nubank, Santander, Inter, Mercado Pago).
 */
define('PLUGGY_CLIENT_ID', '');
define('PLUGGY_CLIENT_SECRET', '');
define('PLUGGY_ITEMS', [
    // '00000000-0000-0000-0000-000000000000' => 'Nubank',
]);
