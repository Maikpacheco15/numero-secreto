<?php
error_reporting(0);
$servidor = "detranpaedb05.detran.reders";
$usuario = "maik";
$senha ='HNVYbe$f4@MR#qxsiJMo';

// inicio abertura conexões
$dbName_eprod="eprod";
$conexao_eprod = pg_connect("host=$servidor dbname=$dbName_eprod user=$usuario password=$senha")
or die ("Não foi possível conectar ao servidor");
echo "Conexão EPROD efetuada com sucesso!!";
echo "\n";

$dbName_gescon="gescon";
$conexao_gescon = pg_connect("host=$servidor dbname=$dbName_gescon user=$usuario password=$senha")
or die ("Não foi possível conectar ao servidor");
echo "Conexão GESCON efetuada com sucesso!!";
echo "\n";

$dbName_common="common";
$conexao_common = pg_connect("host=$servidor dbname=$dbName_common user=$usuario password=$senha")
or die ("Não foi possível conectar ao servidor");
echo "Conexão COMMON efetuada com sucesso!!";
echo "\n";
echo "==============================================";
echo "\n";

// fim abertura conexões

//arr_terceirizados_bd todos os dados do teceirizado vindo do banco

//INÍCIO manipulação de terceirizados do BD
// Listagem de nome e id do grupo de trabalho, servidor_id, funcionario_id e subposto_id  dos dos terceirizados que estão lotados na ouvidoria (setor 151) e grupo_trabalho_tudo_facil_id is not null
$result_terceirizados_tf = pg_query($conexao_gescon, "
select gt.nome as grupo_trabalho, gt.id as grupo_trabalho_id, sub.id as subposto_id, fhp.funcionario_id, serv.id as servidor_id, serv.data_exercicio,
serv.data_desligamento, sub.grupo_trabalho_tudo_facil_id from grupo_trabalho gt
inner join subposto sub
on (gt.id=sub.grupo_trabalho_tudo_facil_id)
inner join funcionario_has_posto fhp
on (fhp.subposto_id=sub.id)
inner join funcionario f
on (f.id=fhp.funcionario_id)
inner join servidor serv
on (serv.pessoa_id=f.pessoa_gescon_id)
where (gt.setor_id=151 and sub.grupo_trabalho_tudo_facil_id is not null)
order by servidor_id
");


$arr_terceirizados_bd = pg_fetch_all($result_terceirizados_tf);

//ordena o arr_terceirizados_bd pelo funcionario_id
array_multisort (array_map(function ($element){
	return $element ['funcionario_id'];
	},$arr_terceirizados_bd),SORT_ASC, $arr_terceirizados_bd);

// pega só o funcionario_id dos terceirizados (para usar em filtro)
$arr_funcionario_id = array ();
foreach($arr_terceirizados_bd  as $chave => $valor)
{
        $arr_funcionario_id [] = $valor ['funcionario_id'];    
}
$arr_funcionario_id_sem_duplic = array_unique($arr_funcionario_id);


// pega só o servidor_id dos terceirizados (para usar em query)
$arr_servidor_id = array ();
foreach($arr_terceirizados_bd  as $chave => $valor)
{
        $arr_servidor_id [] = $valor ['servidor_id'];    
}
$arr_servidor_id_sem_duplic = array_unique($arr_servidor_id);

// transforma o array de servidor_id dos terceirizados em uma string (para usar em query)
$m=0;
foreach($arr_servidor_id_sem_duplic  as $chave => $valor){
        if ($m==0){
                $lista_servidor_id = $lista_servidor_id. $valor;   
        }
        else{
                $lista_servidor_id = $lista_servidor_id ."," . $valor;
        }
        $m++;     
}
//FIM manipulação de terceirizados do BD

//listagem dos protocolos dos terceirizados que estão no grupo_trabalho_tudo_facil
$result_protocolo = pg_query($conexao_eprod, "select p.id, p.ano, date (p.data_criacao), p.servidor_id, p.local_id, p.local_tabela_id from protocolo p inner join grupo_trabalho gt on (gt.id=p.local_id) inner join grupo_trabalho_has_pessoa gthp on (gthp.servidor_id=p.servidor_id) where p.servidor_id in (".$lista_servidor_id.") order by p.ano asc, p.id asc");
$arr_protocolos = pg_fetch_all($result_protocolo);


//pega as linhas do log para extrair o funcionario_id, sub_posto_id do campo operacoes e data. considero que se a linha é menor que 50 não contém troca de lotação 
$result_common=pg_query($conexao_common, "select * from log.gescon where tabela ='funcionario_has_posto'
AND lower (operacao) like '%funcionario_id[%'");
$arr_common = pg_fetch_all($result_common);


$i=0; // para índice do array $arr_funcionario_lotacoes
$arr_funcionarios_log = array();//esse array vai conter os dados extraídos do log
foreach ($arr_common as $chave=>$valor) {   
           
                $onde_procura  = $valor['operacao'];

                //busca o funcionário id
                $posicao = strpos($onde_procura, "funcionario_id['")+16;
                $funcionario_id_aux = intval(substr($onde_procura, $posicao,6));

        
                //busca o subposto id
                $posicao2 = strpos($onde_procura, "subposto_id['")+13;
                $subposto_id_aux = intval(substr($onde_procura, $posicao2,4));
                
                
                $data =(date('d-m-Y', strtotime($valor['data'])));
                  
                $arr_funcionarios_log [$i] ["funcionario_id"] = $funcionario_id_aux;
                $arr_funcionarios_log [$i] ["subposto_id"] = $subposto_id_aux;
                $arr_funcionarios_log [$i] ["data"] = $data;

                $i++;
         
}


//subposto_id vinculados a grupo de trabalho do tudo fácil
$subposto_id = array (
44, 45, 46, 49, 50, 51, 52, 53, 54, 55, 56, 59, 60, 119, 120,
121, 122, 123, 124, 125, 126, 127, 128, 129, 130, 151, 173,
178, 191, 192, 203, 211, 212, 213, 214, 218, 220, 237,     
219, 226, 217, 218, 227, 254, 256, 248, 257
);

//cria um novo array ($arr_funcionarios_log_tf) com a lotações apenas de subposto de tudo fácil
foreach ($arr_funcionarios_log as $chave2 => $valor2){  
        foreach ($subposto_id as $chave1 => $valor1){
                if ( intval($valor2 ["subposto_id"]) == intval($valor1) ){  
                        $arr_funcionarios_log_tf []= $valor2;  
                }  
        }
}

//testes inicio
$i=0;

foreach ($arr_terceirizados_bd as $chave => $valor){  
        
                        echo "\n";
                        echo "==";
                        echo "\n";
                        var_dump ($valor);
                        echo "\n";
                        if ($i==100){
                                echo "aperte uma tecla";
                                $line = fgets(STDIN);
                                $i=0;
                        }
                        ++$i;
                        echo "==";
                        echo "\n";

}
echo "i final = ".$i;
die;

$i=0;

foreach ($arr_funcionarios_log_tf as $chave => $valor){  
        foreach ($arr_terceirizados_bd as $chave2 => $valor2){
                if ($valor ["funcionario_id"] == $valor2 ["funcionario_id"]){  
                        echo "\n";
                        echo "==";
                        echo "\n";
                        echo "F_id log ".$valor ["funcionario_id"];
                        echo "\n";
                        echo "F_id bd ".$valor2 ["funcionario_id"];
                        echo "\n";
                        echo "servidor_id ".$valor2 ["servidor_id"];
                        echo "\n";
                        echo "i= ".$i;
                        echo "\n";
                        if ($i==100){
                                echo "aperte uma tecla";
                                $line = fgets(STDIN);
                                $i=0;
                        }
                        ++$i;
                        echo "==";
                        echo "\n";

                        //$arr_funcionarios_log_tf [$chave] ["servidor_id"] = $valor2 ["servidor_id"]; 
                }
        }
}
echo "i final = ".$i;
die;
print_r ($arr_funcionarios_log_tf);
//testes fim

foreach ($arr_terceirizados_bd as $chave => $valor){
        if ($valor ["funcionario_id"] == 84){
               
                echo "\n";
                print_r ($valor);
                echo "\n";
                echo "entrei";

        }
}
die;

//ordena o arr_funcionarios_log_tf pelo funcionario_id
array_multisort (array_map(function ($element){
	return $element ['funcionario_id'];
	},$arr_funcionarios_log_tf),SORT_ASC, $arr_funcionarios_log_tf);
   
//elimina entradas duplicadas
$tam = sizeof($arr_funcionarios_log_tf);
$arr_funcionarios_log_tf2 = $arr_funcionarios_log_tf;

for ($i=0; ($i<=$tam-1); $i++){
        for ($j=$i+1; ($j<=$tam-1); $j++){ 
                if ($arr_funcionarios_log_tf [$i] ['funcionario_id'] == $arr_funcionarios_log_tf2 [$j] ['funcionario_id']){
                        if ($arr_funcionarios_log_tf [$i] ['subposto_id'] == $arr_funcionarios_log_tf2 [$j] ['subposto_id']){
                                if ($arr_funcionarios_log_tf [$i] ['data'] == $arr_funcionarios_log_tf2 [$j] ['data']){
                                        unset($arr_funcionarios_log_tf[$i]); 
                                }
                        }

                }
        }
}

//conta as modificações de lotação
//a chave so array é o funcuinário id do terceirizado
$qtd_lotacoes = array (); 

$tam = sizeof($arr_funcionarios_log_tf);
$arr_funcionarios_log_tf2 = $arr_funcionarios_log_tf;

for ($i=0; ($i<=$tam-1); $i++){

        if ($arr_funcionarios_log_tf2 [$i] ["funcionario_id"] <> 0){

                $funcionario_id_a_contar = $arr_funcionarios_log_tf2 [$i] ["funcionario_id"];
                $qtd_lotacoes [$funcionario_id_a_contar] = 0;
        };

        for ($j=$i; ($j<=$tam-1); $j++){
                if ($arr_funcionarios_log_tf2 [$j] ['funcionario_id'] <> 0){
                        if ($arr_funcionarios_log_tf2 [$j] ['funcionario_id'] == $funcionario_id_a_contar ){   
                                $qtd_lotacoes [$funcionario_id_a_contar] = $qtd_lotacoes [$funcionario_id_a_contar] +1;                   
                                $arr_funcionarios_log_tf2 [$j] ['funcionario_id'] = 0;
                        }
                }
        }
}

//ordena qtd_lotacoes
asort ($qtd_lotacoes);

//separa quem teve apenas uma lotação de quem teve mais de uma
foreach ($qtd_lotacoes as $chave => $valor) {
        
        if ($valor == 1){
           $qtd_lotacoes_igual_1 [] ["funcionario_id"] = $chave;  
        } else {
                $qtd_lotacoes_mais_de_1 [count ($qtd_lotacoes_mais_de_1)] ["funcionario_id"] = $chave;
                $qtd_lotacoes_mais_de_1 [count ($qtd_lotacoes_mais_de_1)-1] ["qtd"] = $valor;
        }
}


//extrai de arr_terceirizados_bd o terceirizado quem teve apenas uma lotaçao
foreach ($qtd_lotacoes_igual_1 as $chave => $valor){
        foreach ($arr_terceirizados_bd as $chave2 => $valor2){
                if ($valor ["funcionario_id"] == $valor2 ["funcionario_id"]){
                        $arr_terceirizados_1 []= $valor2;
                }
        }

}




// verifica os protocolos de quem teve apenas 1 lotacao - ista de protocolos em que local_id NÃO EH igual grupo_trabalho_id
echo "\n";
echo ("Lista de protocolos em que local_id NÃO EH igual grupo_trabalho_id - Pessoas com apenas 1 lotação");
echo "\n";
$i=0;

foreach ($arr_protocolos as $chave => $valor) {
        foreach ($arr_terceirizados_1 as $chave2 => $valor2){
                if ($valor ['servidor_id'] == $valor2 ['servidor_id']){
                        if ($valor ['local_id'] != $valor2 ['grupo_trabalho_tudo_facil_id']){
                                $local_protocolo_diverge_lotacao [$i] ['protocolo'] = $valor ['id']."/".$valor ['ano'];
                                $local_protocolo_diverge_lotacao [$i] ['servidor_id'] = $valor ['servidor_id'];
                                $local_protocolo_diverge_lotacao [$i] ['funcionario_id'] = $valor2 ['funcionario_id'];
                             
                                $local_protocolo_diverge_lotacao [$i] ['local_id - local protocolo'] = $valor ['local_id'];
                                $local_protocolo_diverge_lotacao [$i] ['grupo_trabalho_tudo_facil_id - lotacao terceirizado'] = $valor2 ['grupo_trabalho_tudo_facil_id'];
                                
                                ++$i;
                        }     
                }
       }
}


echo count ($local_protocolo_diverge_lotacao);
echo "\n";
print_r ($local_protocolo_diverge_lotacao);

// verifica os protocolos de quem teve mais 1 lotacao - lista de protocolos em que local_id NÃO EH igual grupo_trabalho_id
echo "\n";
echo ("Lista de protocolos em que local_id NÃO EH igual grupo_trabalho_id - Pessoas com mais de 1 lotação");
echo "\n";

print_r($qtd_lotacoes_mais_de_1);

echo "\n";

pg_close ($conexao_eprod);
pg_close ($conexao_gescon);
pg_close ($conexao_common);

?>
/*
arr_terceirizados_bd   -  todos os dados do teceirizado vindo do banco
qtd_lotacoes_igual_1   -  array com somente os funcionario_id de quem teve apenas 1 lotação
arr_protocolos  -  lista de protocolos
arr_terceirizados_1 - dados de arr_terceirizados_bd, mas daqueles que tiveram apenas uma lotação.
*/