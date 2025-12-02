<?php

/** /// DOCUMENTAÇÃO ///
 * use >php control/migration.php< para executar esse arquivo
 * 
 * comandos:
 * - setup
 * - ignore
 * - status
 * - run
 * - new
 * 
 * > setup
 *   - cria a tabela no banco de dados e já ignora arquivos presentes na pasta sql
 * 
 * > ignore
 *   - ignora arquivos da pasta sql para sinalizar que já foram executados
 *     (executado automaticamente ao criar a tabela no comando setup)
 * 
 * > status
 *   - mostra quais arquivos dentro de sql se encontram no banco de dados
 *     (se presente no banco de dados entende-se que já foi executado)
 * 
 * > run
 *   - executa e grava arquivos marcados como pendente
 * 
 * > new (nome do arquivo)
 *   - cria um novo arquivo sql com a contagem organizada e com o nome fornecido
 */

$auth = 0;

error_reporting(E_ERROR);

require_once 'config.php';

error_reporting(E_ALL);

define('COR_NORMAL',"\033[0m");
define('COR_SUCESSO',"\033[0;32m");
define('COR_AVISO',"\033[0;33m");
define('COR_ERRO',"\033[0;31m");
// define('COR_INFO',"\033[0;34m");
// define('COR_SUTIL',"\033[0;90m");

if (!isset($argv[1]))
{
    echo 'comandos: setup, status, run, new', PHP_EOL;
    exit;
}

switch ($argv[1] ?? '')
{
    case 'setup':
        $primeira_vez = true;
        $dados = get_dados('show tables', []);
        foreach ($dados as $tabela)
            foreach ($tabela as $_ => $nome)
                if ($tabela === 'versoes_alteracoes_banco')
                    $primeira_vez = false;

        $sql = "CREATE TABLE IF NOT EXISTS versoes_alteracoes_banco
                (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    arquivo TINYTEXT NOT NULL,
                    data TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP()
                )";
        roda_query($sql, []);
        echo 'tabela criada com sucesso', PHP_EOL;

        if ($primeira_vez)
        {
            exec('php control/migration.php ignore');
            echo 'arquivos já existentes foram ignorados', PHP_EOL;
        }
    break;
    case 'ignore':
        $scripts = scandir('sql');
        foreach ($scripts as $arquivo)
        {
            if ($arquivo === '.' || $arquivo === '..')
                continue;

            $sql = 'SELECT arquivo FROM versoes_alteracoes_banco WHERE arquivo = ?';
            $valores = [$arquivo];
            $registro = get_dados($sql, $valores);

            if (count($registro) === 0)
            {
                echo COR_AVISO, '[IGNORANDO] ', COR_NORMAL, $arquivo, PHP_EOL;

                $sql = 'INSERT INTO versoes_alteracoes_banco (arquivo)
                        VALUES (?)';
                $valores = [$arquivo];
                roda_query($sql, $valores);
            }
        }
    break;
    case 'status':
        $scripts = scandir('sql');
        foreach ($scripts as $arquivo)
        {
            if ($arquivo === '.' || $arquivo === '..')
                continue;

            $sql = 'SELECT arquivo FROM versoes_alteracoes_banco WHERE arquivo = ?';
            $valores = [$arquivo];
            $registro = get_dados($sql, $valores);

            if (count($registro) === 0)
                echo COR_AVISO, '[PENDENTE] ', COR_NORMAL, $arquivo, PHP_EOL;

            else
                echo COR_SUCESSO, '[OK] ', COR_NORMAL, $arquivo, PHP_EOL;
        }
    break;
    case 'run':
        $scripts = scandir('sql');
        foreach ($scripts as $arquivo)
        {
            if ($arquivo === '.' || $arquivo === '..')
                continue;

            $sql = 'SELECT arquivo FROM versoes_alteracoes_banco WHERE arquivo = ?';
            $valores = [$arquivo];
            $registro = get_dados($sql, $valores);

            if (count($registro) === 0)
            {
                $sql = file_get_contents("sql/$arquivo");
                $bd = roda_query($sql, []);

                if (!$bd['status'])
                {
                    echo COR_ERRO, '[ERRO] ', COR_NORMAL, $bd[0], PHP_EOL;
                    continue;
                }

                $sql = 'INSERT INTO versoes_alteracoes_banco (arquivo)
                        VALUES (?)';
                $valores = [$arquivo];
                roda_query($sql, $valores);

                echo COR_SUCESSO, '[OK] ', COR_NORMAL, $arquivo, PHP_EOL;
            }
        }
    break;
    case 'new':
        if (!isset($argv[2]))
        {
            echo 'uso: new nome do arquivo', PHP_EOL;
            exit;
        }
        for ($contador = 1; $contador < 10000; $contador ++)
        {
            $numeracao = str_pad($contador,5,'0', STR_PAD_LEFT);
            $arquivos = glob("sql/$numeracao*");

            if (count($arquivos) === 0)
            {
                array_shift($argv);
                array_shift($argv);
                $nome = implode('_', $argv);

                touch("sql/{$numeracao}_{$nome}.sql");
                break;
            }
        }
    break;
}
