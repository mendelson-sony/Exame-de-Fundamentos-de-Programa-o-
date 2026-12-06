<?php
class Database {
    private $db;
    
    public function __construct() {
        try {
            // Cria a pasta Banco de dados se não existir
            $dbDir = __DIR__ . '/../Banco de dados';
            if (!is_dir($dbDir)) {
                mkdir($dbDir, 0777, true);
            }
            
            $this->db = new PDO('sqlite:' . $dbDir . '/escola.db');
            $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->createTables();
        } catch(PDOException $e) {
            die("Erro na conexão: " . $e->getMessage());
        }
    }
    
    private function createTables() {
        // Tabela de usuários
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS usuarios (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nome TEXT NOT NULL,
                email TEXT UNIQUE NOT NULL,
                senha TEXT NOT NULL,
                nivel_acesso INTEGER NOT NULL DEFAULT 1,
                turma_id INTEGER,
                codigo_estudante VARCHAR(6),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // Tabela de turmas
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS turmas (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nome TEXT NOT NULL,
                ano TEXT NOT NULL,
                turno TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // Tabela de cursos
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS cursos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nome TEXT NOT NULL,
                descricao TEXT,
                duracao TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // Tabela de módulos
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS modulos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                curso_id INTEGER NOT NULL,
                nome TEXT NOT NULL,
                professor_id INTEGER,
                descricao TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(curso_id) REFERENCES cursos(id),
                FOREIGN KEY(professor_id) REFERENCES usuarios(id)
            )
        ");
        
        // Tabela de pagamentos
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS pagamentos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                usuario_id INTEGER NOT NULL,
                mes TEXT NOT NULL,
                valor REAL NOT NULL,
                status TEXT DEFAULT 'pendente',
                data_pagamento DATETIME,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(usuario_id) REFERENCES usuarios(id)
            )
        ");
        
        // Tabela de horários
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS horarios (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                turma_id INTEGER NOT NULL,
                horario_json TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(turma_id) REFERENCES turmas(id)
            )
        ");
        
        // Tabela de requerimentos/extensões
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS requerimentos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                usuario_id INTEGER NOT NULL,
                tipo TEXT NOT NULL,
                descricao TEXT NOT NULL,
                dias_solicitados INTEGER,
                status TEXT DEFAULT 'pendente',
                resposta_admin TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(usuario_id) REFERENCES usuarios(id)
            )
        ");
        
        // Tabela de disciplinas
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS disciplinas (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nome TEXT NOT NULL,
                professor_id INTEGER,
                turma_id INTEGER,
                carga_horaria INTEGER,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(professor_id) REFERENCES usuarios(id),
                FOREIGN KEY(turma_id) REFERENCES turmas(id)
            )
        ");
        
        // Tabela de notas
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS notas (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                usuario_id INTEGER NOT NULL,
                disciplina_id INTEGER NOT NULL,
                bimestre INTEGER NOT NULL,
                nota REAL NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(usuario_id) REFERENCES usuarios(id),
                FOREIGN KEY(disciplina_id) REFERENCES disciplinas(id)
            )
        ");
        
        // Tabela de frequência
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS frequencia (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                usuario_id INTEGER NOT NULL,
                disciplina_id INTEGER NOT NULL,
                data DATE NOT NULL,
                presente BOOLEAN DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(usuario_id) REFERENCES usuarios(id),
                FOREIGN KEY(disciplina_id) REFERENCES disciplinas(id)
            )
        ");
        
        // Tabela de eventos
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS eventos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                titulo TEXT NOT NULL,
                descricao TEXT,
                data_evento DATE NOT NULL,
                tipo TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // Tabela de mensagens
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS mensagens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                remetente_id INTEGER NOT NULL,
                destinatario_id INTEGER,
                turma_id INTEGER,
                titulo TEXT NOT NULL,
                mensagem TEXT NOT NULL,
                lida BOOLEAN DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(remetente_id) REFERENCES usuarios(id),
                FOREIGN KEY(destinatario_id) REFERENCES usuarios(id),
                FOREIGN KEY(turma_id) REFERENCES turmas(id)
            )
        ");
        
        // Tabela de anexos
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS anexos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                mensagem_id INTEGER,
                nome_arquivo TEXT NOT NULL,
                caminho_arquivo TEXT NOT NULL,
                tipo_arquivo TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(mensagem_id) REFERENCES mensagens(id)
            )
        ");
        
        // Tabela de configurações
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS configuracoes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                chave TEXT UNIQUE NOT NULL,
                valor TEXT NOT NULL,
                descricao TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        // Tabela de associação professor-disciplina
$this->db->exec("
    CREATE TABLE IF NOT EXISTS professor_disciplinas (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        professor_id INTEGER NOT NULL,
        disciplina_id INTEGER NOT NULL,
        turma_id INTEGER NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY(professor_id) REFERENCES usuarios(id),
        FOREIGN KEY(disciplina_id) REFERENCES disciplinas(id),
        FOREIGN KEY(turma_id) REFERENCES turmas(id)
    )
");

// Tabela de notas
$this->db->exec("
    CREATE TABLE IF NOT EXISTS notas (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        professor_id INTEGER NOT NULL,
        estudante_id INTEGER NOT NULL,
        disciplina_id INTEGER NOT NULL,
        turma_id INTEGER NOT NULL,
        bimestre INTEGER NOT NULL,
        nota REAL NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY(professor_id) REFERENCES usuarios(id),
        FOREIGN KEY(estudante_id) REFERENCES usuarios(id),
        FOREIGN KEY(disciplina_id) REFERENCES disciplinas(id),
        FOREIGN KEY(turma_id) REFERENCES turmas(id)
    )
");
        
        // Tabela de logs
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                usuario_id INTEGER,
                acao TEXT NOT NULL,
                descricao TEXT,
                ip TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(usuario_id) REFERENCES usuarios(id)
            )
        ");
        
        // Inserir dados iniciais
        $this->insertInitialData();
    }
    
    private function insertInitialData() {
        // Inserir admin padrão com código "ADMIN"
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM usuarios WHERE nivel_acesso = 3");
        $stmt->execute();
        
        if($stmt->fetchColumn() == 0) {
            $stmt = $this->db->prepare("
                INSERT INTO usuarios (nome, email, senha, nivel_acesso, codigo_estudante) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute(['Administrador', 'admin@escola.com', password_hash('admin123', PASSWORD_DEFAULT), 3, 'ADMIN']);
        }
        
        // NÃO inserir turmas pré-cadastradas - o admin criará manualmente
        
        // NÃO inserir disciplinas pré-cadastradas - o admin criará manualmente
        
        // Inserir configurações padrão
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM configuracoes");
        $stmt->execute();
        
        if($stmt->fetchColumn() == 0) {
            $configuracoes = [
                ['valor_mensalidade', '250.00', 'Valor da mensalidade escolar'],
                ['prazo_pagamento', '10', 'Dia do vencimento da mensalidade'],
                ['nome_escola', 'SON EDU - Escola Secundária', 'Nome da instituição'],
                ['telefone_escola', '+258 84 123 4567', 'Telefone da escola'],
                ['email_escola', 'contato@sonedu.edu.mz', 'Email da escola'],
                ['endereco_escola', 'Av. Marginal, Pemba - Cabo Delgado', 'Endereço da escola'],
                ['turnos_disponiveis', 'Manhã,Tarde,Noite', 'Turnos disponíveis para turmas']
            ];
            
            $stmt = $this->db->prepare("INSERT INTO configuracoes (chave, valor, descricao) VALUES (?, ?, ?)");
            foreach($configuracoes as $config) {
                $stmt->execute($config);
            }
        }
    }
    
    // Função para obter turnos disponíveis
    public function getTurnosDisponiveis() {
        return ['Manhã', 'Tarde', 'Noite'];
    }
    
    // Função para validar turno
    public function validarTurno($turno) {
        $turnos = $this->getTurnosDisponiveis();
        return in_array($turno, $turnos);
    }
    
    public function getConnection() {
        return $this->db;
    }
}
?>