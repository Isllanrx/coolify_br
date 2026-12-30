<x-emails.layout tom="erro" situacao="Sem conexão" :titulo="'Servidor '.$name.' inacessível'" :link="base_url()" :dados="['Servidor' => $name, 'Horário' => now()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i')]">
O Coolify perdeu o acesso ao servidor. Deploys e verificações ficam parados até a conexão voltar.
</x-emails.layout>
