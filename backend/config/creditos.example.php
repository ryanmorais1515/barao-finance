<?php
/**
 * Acompanhamento dos créditos de IA (copie para creditos.php, que fica fora do Git).
 *
 * Sem chaves de admin o app ainda percebe quando o crédito ACABA (teste mínimo com a chave normal).
 * Com elas, mostra quanto foi gasto desde a recarga e avisa antes de acabar:
 *  - Anthropic: platform.claude.com > Settings > Admin keys (exige conta de organização)
 *  - OpenAI:    platform.openai.com > Settings > Organization > Admin keys
 */
return [
    'anthropic_admin_key' => '',   // sk-ant-admin...
    'openai_admin_key'    => '',   // sk-admin-...
    'alerta_usd'          => 5,    // avisa no WhatsApp quando restar menos que isso
];
