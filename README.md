# Rede

Sistema para organizar a rede de computadores da unidade em um só lugar: **quais equipamentos estão na rede e com qual IP**, **onde fica cada cabo, rack, switch e ponto de rede**, e **como está a cobertura do Wi-Fi** em cada prédio.

Ele substitui planilhas e anotações soltas. Quando alguém pergunta "qual IP está livre?", "esta tomada da sala 10 vai para qual porta do switch?" ou "o Wi-Fi pega bem no segundo andar?", a resposta está aqui.

---

## O que dá para fazer

### Equipamentos e IPs

É o coração do sistema. Cada equipamento (computador, impressora, câmera, telefone, AP etc.) é cadastrado pelo **MAC address** e recebe um **IP fixo** numa das redes.

- **Cadastro simples:** informe o MAC (pode colar com hífen, ponto ou sem separador, o sistema ajusta), o patrimônio, o local e uma descrição.
- **IP automático:** ao escolher a rede, o sistema já sugere o próximo IP livre. Também dá para digitar outro, e ele avisa na hora se o IP está fora da faixa, se é o gateway ou se já está com outro equipamento (com link para esse equipamento).
- **Tipos de equipamento:** cada equipamento pode ter um ou mais tipos (ex.: *Impressora* e *Scanner* ao mesmo tempo). Os tipos aparecem como etiquetas coloridas e servem de filtro na lista.
- **Ativo ou desativado:** um equipamento desativado perde o IP e sai da rede, mas o cadastro continua guardado para ser reativado depois.
- **Anexos:** dá para anexar arquivos ao equipamento (nota fiscal, foto da etiqueta, manual).
- **Busca e exportação:** busca por MAC, patrimônio, IP, local ou descrição, com filtro por rede e por tipo. O resultado pode ser baixado em planilha (CSV, abre no Excel/LibreOffice).

### Redes e DHCP

- **Cadastro das redes** (faixa de IP, gateway, VLAN, DNS etc.), com a contagem de IPs livres em cada uma.
- **Administradores de rede:** uma pessoa pode ser responsável por uma ou mais redes. Ela entra no sistema e vê e cadastra **apenas** os equipamentos das redes dela, sem acesso ao resto.
- **Migrar equipamentos entre redes:** move todos os equipamentos de uma rede para outra de uma vez; cada um recebe automaticamente um IP livre na rede nova.
- **Geração do DHCP:** o sistema gera sozinho o arquivo de configuração dos servidores DHCP (formatos *ISC dhcpd* e *Kea*). Os servidores baixam esse arquivo automaticamente, então um equipamento cadastrado aqui passa a receber o IP certo sem ninguém editar arquivo à mão. No Kea, cada rede entrega IP só aos equipamentos cadastrados; regras especiais (faixa aberta para visitantes, configuração automática de telefones etc.) ficam nas "opções extras do Kea" da rede e na configuração global do Kea.

### Prédios, plantas e salas

- **Prédios** com suas **plantas baixas** (imagem ou PDF de cada andar).
- **Salas marcadas na planta:** clica-se na planta para posicionar cada sala; depois é possível ver, na planta, onde estão os pontos de rede.
- **Percursos de infraestrutura:** desenho de eletrocalhas, canaletas e dutos por cima da planta, para saber por onde passam os cabos.
- **Impressão:** as plantas de um prédio podem ser impressas ou salvas em PDF, e algumas podem ficar públicas (sem login).

### Racks, switches e patch panels

- **Salas de telecom (TR)** de cada prédio, com seus **racks**.
- **Desenho do rack:** os equipamentos aparecem na ordem em que estão montados, e dá para reordenar arrastando.
- **Switches:** cada switch é ligado ao equipamento correspondente (MAC/IP) e a um **modelo** (fabricante, quantidade de portas, PoE). As portas podem receber um **tipo** (ex.: *Acesso*, *Uplink*, *Câmeras*), que indica quais VLANs passam por ela, com cor para identificar no desenho.
- **Switches pendentes:** lista os equipamentos que estão numa rede de gerência de switches mas ainda não foram colocados em nenhum rack, para não esquecer nenhum.
- **Patch panels:** cada porta do patch panel é ligada a uma **sala** (o ponto de rede na parede) e, por um **patch cord**, a uma porta de switch. Assim se rastreia o caminho completo: *tomada da sala → patch panel → switch*.
- **Folha de conferência:** impressão do rack (ou de todos os racks do prédio) para conferir no local.

### Wi-Fi

- **Access points (APs)** posicionados na planta, cada um ligado ao seu equipamento (MAC/IP).
- **Tipos de AP:** cadastro dos modelos com potência, ganho e sensibilidade, usados no cálculo da cobertura.
- **Mapa de cobertura:** a partir da posição, altura, direção e canal de cada AP, o sistema desenha um mapa de calor estimando a força do sinal em cada ponto do andar.
- **Página pública do Wi-Fi:** qualquer pessoa, sem login, pode ver na página inicial os prédios com a cobertura de cada andar.

### Histórico (log)

Toda criação, alteração ou exclusão fica registrada: **quem fez, quando e o que mudou** (valor antigo e novo). Serve para responder "quem trocou o IP desta impressora?" e para desfazer enganos.

---

## Quem pode fazer o quê

| Perfil | O que acessa |
|---|---|
| **Visitante (sem login)** | Página pública do Wi-Fi e plantas marcadas como públicas. |
| **Administrador de rede** | Apenas os equipamentos das redes pelas quais é responsável: consultar, cadastrar, alterar, anexar arquivos e excluir. |
| **Administrador** | Tudo: redes, DHCP, prédios, racks, switches, Wi-Fi, tipos, log. Só ele pode desativar equipamentos. |

O login é feito com a **Senha Única USP**.

---

## Cadastros de apoio (menu Administração)

São as listas usadas nos outros cadastros. Normalmente são preenchidas uma vez e mudam pouco:

- **Tipos de equipamento:** Impressora, Câmera, Desktop etc.
- **Tipos de porta de patch panel** e **tipos de porta de switch**.
- **Modelos de switch.**
- **Tipos de AP.**

---

## Instalação (desenvolvimento)

Configure o ambiente:

    cp .env.example .env
    docker compose up --build

Coloque `http://127.0.0.1:8000` no `APP_URL` do `.env`.

Gere a chave e rode as migrations:

    docker exec rede php artisan key:generate
    docker exec rede php artisan migrate

Acesse http://127.0.0.1:8000

### Servidores DHCP

Os servidores DHCP baixam a configuração por POST, informando a chave `CONSUMER_DEPLOY_KEY` definida no `.env`:

    curl -s -X POST -d consumer_deploy_key=... https://servidor/api/dhcpd.conf
    curl -s -X POST -d consumer_deploy_key=... https://servidor/api/kea

### Testes

    docker exec rede php artisan test

Os testes usam transações e não apagam o banco local, mas precisam de um usuário administrador cadastrado nele.
