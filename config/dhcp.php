<?php

return [
    // Chave que os servidores DHCP enviam (consumer_deploy_key) para baixar a configuração
    // em POST /api/dhcpd.conf e /api/kea. Sem chave definida, a API fica desligada.
    'consumer_deploy_key' => env('CONSUMER_DEPLOY_KEY'),
];
