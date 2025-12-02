<?php
error_reporting(0);
$servidor = "detranpaedb05.detran.reders";
$usuario = "maik";
//$senha ="Xnoi9cCc#j#aQ5yi2PEN";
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




// Listagem de nome e id do grupo de trabalho, servidor_id, funcionario_id e subposto_id  dos dos terceirizados que estão lotados na ouvidoria (setor 151) e grupo_trabalho_tudo_facil_id is not null
$result_terceirizados_tf = pg_query($conexao_gescon, "
select gt.nome,gt.id as grupo_trabalho_id, sub.id as subposto_id, fhp.funcionario_id, serv.id as servidor_id, serv.data_exercicio,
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

$arr_terceirizados_tf = pg_fetch_all($result_terceirizados_tf);

// pega só o funcionario_id dos terceirizados (para usar em filtro)
$arr_funcionario_id = array ();
foreach($arr_terceirizados_tf  as $chave => $valor)
{
        $arr_funcionario_id [] = $valor ['funcionario_id'];    
}

$arr_funcionario_id_sem_duplic = array_unique($arr_funcionario_id);



// pega só o servidor_id dos terceirizados (para usar em query)
$arr_servidor_id = array ();
foreach($arr_terceirizados_tf  as $chave => $valor)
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



//listagem dos protocolos dos terceirizados que estão no grupo_trabalho_tudo_facil
$result_protocolo = pg_query($conexao_eprod, "select p.id, p.ano, date (p.data_criacao), p.servidor_id, p.local_id, p.local_tabela_id from protocolo p inner join grupo_trabalho gt on (gt.id=p.local_id) inner join grupo_trabalho_has_pessoa gthp on (gthp.servidor_id=p.servidor_id) where p.servidor_id in (".$lista_servidor_id.") order by p.ano asc, p.id asc");
$arr_protocolos = pg_fetch_all($result_protocolo);


//pega a linha do log para extrair o funcionario_id, sub_posto_id do campo operacoes e data. considero que se a linha é menor que 50 não contém troca de lotação       
$result_common=pg_query($conexao_common, "select * from log.gescon where tabela ='funcionario_has_posto'");
$arr_common = pg_fetch_all($result_common);
//var_dump ($arr_common);die;

$i=0;
$arr_funcionario_lotacoes = array();
foreach ($arr_common as $chave=>$valor) {    
        if (strlen ($valor['operacao'])>50){
           
           $onde_procura=$valor['operacao'];

           $o_que_procura="funcionario_id['";
           $posicao=strpos($onde_procura, $o_que_procura)+16;
           $funcionario_id_aux = intval(substr($onde_procura, $posicao,3));

           $o_que_procura2 = "subposto_id['";
           $posicao = strpos($onde_procura, $o_que_procura2)+13;
           $subposto_id_aux = intval(substr($onde_procura, $posicao,4)); 
          
           $data =(date('d-m-Y', strtotime($valor['data'])));

                      
           $arr_funcionario_lotacoes [$i] ["funcionario_id"] = $funcionario_id_aux;
           $arr_funcionario_lotacoes [$i] ["subposto_id"] = $subposto_id_aux;
           $arr_funcionario_lotacoes [$i] ["data"] = $data;

           $i++;

        }
         
}

//subposto_id vinculados a grupo de trabalho do tudo fácil
$subposto_id = array (119,120, 121, 125, 126, 178, 237, 173, 191, 192, 203, 151, 211, 212, 213, 214, 219, 220, 226, 217, 218, 227, 254, 256, 248, 257);

//cria um novo array de troca de lotações exclusivo de que está no grupo de trabalho do tudo fácil
foreach ($subposto_id as $chave1 => $valor1){
        foreach ($arr_funcionario_lotacoes as $chave2 => $valor2){
                if (intval($valor1) == intval($valor2 ["subposto_id"])){
                        $arr_lotacoes_funcionario_tf []= $valor2;
                              
              }  

        }
}

print_r("\n");
//print_r($arr_lotacoes_funcionario_tf);
var_dump ($arr_lotacoes_funcionario_tf);
print_r("\n");

die;

//ordena o array $arr_funcionario_lotacoes, tem que refazer para $arr_lotacoes_funcionario_tf
$aux = array ();
$tam = sizeof($arr_funcionario_lotacoes);

for ($i=0;$i<=$tam; ++$i){
        for ($j=0;$j<=$tam; ++$j){
                if ($arr_funcionario_lotacoes[$i] ["funcionario_id"] < $arr_funcionario_lotacoes[$j] ["funcionario_id"]){
                        $aux [0] = $arr_funcionario_lotacoes[$i];
                        $arr_funcionario_lotacoes[$i] = $arr_funcionario_lotacoes[$j];
                        $arr_funcionario_lotacoes[$j] = $aux [0];
                }
        }
}








//contagem_lotacoes - cortar
/*
$result_contagem_lotacao = pg_query($conexao_gescon, "select funcionario_id, count (p.id) as qtd from funcionario_has_posto fhp
inner join subposto s
on (fhp.subposto_id=s.id)
inner join funcionario f
on (f.id=fhp.funcionario_id)
inner join pessoa p
on (p.id=f.pessoa_gescon_id)
where s.setor_id=151
group by funcionario_id
order by qtd desc");
$arr_contagem_lotacoes = pg_fetch_all($result_contagem_lotacao);
*/



// separa que nunca trocou de lotacaode de quem já trocou - cortar
/*
$arr_trocou = array ();
$arr_nao_trocou = array ();
foreach ($arr_contagem_lotacoes as $chave => $valor){
        $valor ["qtd"] == 1 ? $arr_nao_trocou [] = $valor: $arr_trocou [] = $valor;
};


*/

// verifica os protocolos de quem teve apenas 1 lotacao
/*
echo "\n";
//echo ("Lista de protocolos em que local_id NÃO EH igual grupo_trabalho_id");
echo "\n";
$j=0;
*/

/*
foreach ($arr_nao_trocou as $chave1=> $terceirizado_que_nao_trocou_lotacao){
        foreach ($arr_terceirizados_tf as $chave2 => $terceirizado){ 
           if (intval($terceirizado_que_nao_trocou_lotacao ["funcionario_id"]) == intval($terceirizado["funcionario_id"])){
                foreach ($arr_protocolos as $chave3 => $protocolo){

                 echo "\n";
               // /echo (intval($terceirizado["servidor_id"]));
                echo "\n";
                //echo (intval ($protocolo ["servidor_id"]));
                echo "\n";

                        if (intval($terceirizado["servidor_id"]) == intval ($protocolo ["servidor_id"])){  
                                if (intval($terceirizado ["grupo_trabalho_id"]) <> intval($protocolo ["local_id"])){
                                        $j++;
                                        echo "\n";
                                        echo $j."º protocolo da lista"; 
                                        echo "\n";
                                        echo ("servidor_id de terceirizado: ".$terceirizado["servidor_id"]);
                                        echo "\n";
                                        echo ("servidor_id de protocolo: ".$protocolo["servidor_id"]);
                                        echo "\n";
                                        echo ("SPD: ".$protocolo ["id"]);
                                        echo "\n";
                                        echo ("data_criacao: ".$protocolo["data_criacao"]);
                                        echo "\n";
                                        echo ("grupo_trabalho_id de terceirizado: ".$terceirizado["grupo_trabalho_id"]);
                                        echo "\n";
                                        echo ("local_id de protocolo: ".$protocolo["local_id"]);
                                        echo ("setor protocolador (origem) de protocolo: ".$protocolo["nome"]);
                                        echo "\n";                                                       
                                        echo ("======");
                                }
                    }
                }
            }
        }
}
                        
        
/*
echo "\n";
echo ("Lista de protocolos em que local_id NÃO era igual grupo_trabalho_id");
echo "\n";
$j=0;
foreach ($arr_nao_trocou as $chave1=> $terceirizado_nao_trocou_lotacao){
        foreach ($arr_terceirizados_tf as $chave2 => $lista_de_todos_tercerizados){
           if ($tercerizado_nao_trocou_lotacao ["funcionario_id"] == $lista_de_todos_tercerizados["funcionario_id"]){
                foreach ($arr_protocolos as $chave3 => $lista_de_todos_protocolos){
                   if ($lista_de_todos_tercerizados["servidor_id"] == $lista_de_todos_protocolos ["servidor_id"] ){        
                        if ($lista_de_todos_tercerizados["grupo_trabalho_id"]<>$lista_de_todos_protocolos["local_id"]);
                                $j++;
                                echo "\n";
                                echo $j."º protocolo da lista";
                                echo "\n";
                                echo ("lista de todos os terceirizados_servidor_id: ".$lista_de_todos_tercerizados["servidor_id"]);
                                echo "\n";
                                echo ("SPD: ".$lista_de_todos_protocolos["id"]);
                                echo "\n";
                                echo ("data_criacao: ".$lista_de_todos_protocolos["data_criacao"]);
                                echo "\n";
                                echo ("lista_de_todos_protocolos_servidor_id: ".$lista_de_todos_protocolos["servidor_id"]);
                                echo "\n";
                                echo ("lista de todos os terceirizados_grupo_trabalho_id: ".$lista_de_todos_tercerizados["grupo_trabalho_id"]);
                                echo "\n";
                                echo ("lista_de_todos_protocolos_local_id: ".$lista_de_todos_protocolos["local_id"]);
                                echo "\n";                            
                                                                
                                echo ("======");
                        }     
                }
            }
        }
}

*/





//impressoes


//arr_terceirizados: funcionario_id, servidor_id, data_exercicio, data_desligamento, gt.nome, gt.id as grupo_trabalho_id, sub.id as subposto_id, sub.grupo_trabalho_tudo_facil_id, 
/*
echo "\n";
echo ("===============================================================================================");
echo "\n";
echo "arr_terceirizados: funcionario_id, servidor_id, data_exercicio, data_desligamento, gt.nome, gt.id as grupo_trabalho_id, sub.id as subposto_id, sub.grupo_trabalho_tudo_facil_id, ";
echo "\n";
echo ("qw");
echo "\n";
echo ("===============================================================================================");
echo "\n";


foreach($arr_terceirizados_tf  as $chave => $valor)
{
        echo ("funcionario_id: ".$valor ['funcionario_id']);
        echo "\n";
        echo ("servidor_id: ".$valor ['servidor_id']);
        echo "\n";
        echo ("data_exercicio: ".$valor ['data_exercicio']);
        echo "\n";
        echo ("data_desligamento: ".$valor ['data_desligamento']);
        echo "\n";
        echo ("gt.nome: ".$valor ['nome']);
        echo "\n";
        echo ("grupo_trabalho_id: ".$valor ['grupo_trabalho_id']);
        echo "\n";
        echo ("subposto_id: ".$valor ['subposto_id']);
        echo "\n";
        echo ("grupo_trabalho_tudo_facil_id: ".$valor ['grupo_trabalho_tudo_facil_id']);
        echo "\n";
        echo ("==");
        echo "\n";
        
}
echo "\n";
echo ("===============================================================================================");
echo "\n";
*/

//arr_funcionario_lotacoes
/*
echo "\n";
echo ("===============================================================================================");
echo "\n";
echo "arr_funcionario_lotacoes";
echo "\n";
echo ("===============================================================================================");
echo "\n";
echo ("qw");
echo "\n";

foreach($arr_funcionario_lotacoes  as $chave => $valor)
{

        echo ("funcionario_id: ".$valor ['funcionario_id']);
        echo "\n";
        echo ("subposto_id: ".$valor ['subposto_id']);
        echo "\n";
        echo ("data: ".$valor ['data']);
        echo "\n";
        echo ("==");
        echo "\n";
        
}
*/


//arr_protocolos
/*
echo "\n";
echo ("===============================================================================================");
echo "\n";
echo "arr_protocolos";
echo "\n";
echo ("qw");
echo "\n";
echo ("===============================================================================================");
echo "\n";


foreach($arr_protocolos  as $chave => $valor)
{

        echo ("id: ".$valor ['id']);
        echo "\n";
        echo ("ano: ".$valor ['ano']);
        echo "\n";
        echo ("tipo_id: ".$valor ['tipo_id']);
        echo "\n";
        echo ("data_criacao: ".$valor ['data_criacao']);
        echo "\n";
        echo ("servidor_id: ".$valor ['servidor_id']);
        echo "\n";
        echo ("local_id: ".$valor ['local_id']);
        echo "\n";
        echo ("local_tabela_id: ".$valor ['local_tabela_id']);
        echo "\n";
        echo ("==");
        echo "\n";
        
} 

*/

//arr_conta_lotacoes
/*
echo "\n";
echo ("===============================================================================================");
echo "\n";
echo "arr_conta_lotacoes";
echo "\n";
echo ("qw");
echo "\n";
echo ("===============================================================================================");
echo "\n";
foreach ($arr_contagem_lotacoes as $chave => $valor){

        echo "\n";
        echo ("======");
        echo "\n";

        echo ("funcionario_id: ".$valor["funcionario_id"]);
        echo "\n";
        echo ("qtd: ".$valor["qtd"]);
        echo "\n";
        echo ("======");
        echo "\n";
}
echo "\n";
*/



//arr_trocou
/*
echo "\n";
echo ("===============================================================================================");
echo "\n";
echo "arr_trocou";
echo "\n";
echo ("qw");
echo "\n";
echo ("===============================================================================================");
echo "\n";
foreach ($arr_trocou as $chave => $valor){

        echo "\n";
        echo ("======");
        echo "\n";

        echo ("funcionario_id: ".$valor["funcionario_id"]);
        echo "\n";
        echo ("qtd: ".$valor["qtd"]);
        echo "\n";
        echo ("======");
        echo "\n";
}
echo "\n";
*/


//arr_nao_trocou
/*
echo "\n";
echo ("===============================================================================================");
echo "\n";
echo "arr_nao_trocou";
echo "\n";
echo ("qw");
echo "\n";
echo ("===============================================================================================");
echo "\n";

foreach ($arr_nao_trocou as $chave => $valor){

        echo "\n";
        echo ("======");
        echo "\n";

        echo ("funcionario_id: ".$valor["funcionario_id"]);
        echo "\n";
        echo ("qtd: ".$valor["qtd"]);
        echo "\n";
        echo ("======");
        echo "\n";
}
echo "\n";

echo ("===============================================================================================");
*/

pg_close ($conexao_eprod);
pg_close ($conexao_gescon);
pg_close ($conexao_common);

?>