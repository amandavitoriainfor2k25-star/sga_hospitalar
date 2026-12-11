<?php
// Arquivo: consulta_pdf.php
// [RF011] Gera o PDF com os dados da triagem e da consulta (só para o Médico).
require_once 'includes/conexao.php';
require_once 'includes/seguranca.php';
require_once 'includes/pdf.php';
exigir_perfil(['Médico']);

$atendimento_id = (int) ($_GET['atendimento_id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT a.id, a.solicitacao, a.data_abertura,
            p.nome AS paciente, p.cpf, p.cns, p.data_nascimento, p.genero,
            t.temperatura, t.pressao_arterial, t.frequencia_cardiaca, t.frequencia_respiratoria,
            t.glicemia, t.peso, t.altura, t.imc, t.alergias, t.comorbidades, t.observacoes, t.data_triagem,
            r.descricao AS risco, fe.nome AS enfermeiro,
            c.queixa_principal, c.anamnese, c.cid, c.diagnostico, c.relato_diagnostico,
            c.medicamento, c.data_atendimento, c.horario_final, fm.nome AS medico, fm.numero_conselho
     FROM atendimentos a
     INNER JOIN pacientes p ON p.id = a.paciente_id
     INNER JOIN triagens t ON t.atendimento_id = a.id
     INNER JOIN riscos r ON r.id = t.risco_id
     INNER JOIN funcionarios fe ON fe.id = t.enfermeiro_id
     INNER JOIN consultas c ON c.atendimento_id = a.id
     INNER JOIN funcionarios fm ON fm.id = c.medico_id
     WHERE a.id = ?"
);
$stmt->execute([$atendimento_id]);
$d = $stmt->fetch();

if (!$d) {
    die('Atendimento não encontrado ou ainda sem consulta.');
}

$pdf = new PdfSimples();
$pdf->titulo('Hospital e Maternidade Antonina Aderaldo Castelo');
$pdf->subtitulo('Resumo do Atendimento Nº ' . $d['id']);
$pdf->linhaVazia();

$pdf->subtitulo('DADOS DO PACIENTE');
$pdf->campo('Nome', $d['paciente']);
$pdf->campo('CPF', $d['cpf']);
$pdf->campo('CNS', $d['cns']);
$pdf->campo('Data de nascimento', date('d/m/Y', strtotime($d['data_nascimento'])));
$pdf->campo('Gênero', $d['genero']);
$pdf->campo('Abertura do atendimento', date('d/m/Y H:i', strtotime($d['data_abertura'])));
$pdf->campo('Solicitação', $d['solicitacao']);
$pdf->linhaVazia();

$pdf->subtitulo('TRIAGEM CLÍNICA');
$pdf->campo('Enfermeiro(a) responsável', $d['enfermeiro']);
$pdf->campo('Data da triagem', date('d/m/Y H:i', strtotime($d['data_triagem'])));
$pdf->campo('Grau de risco', $d['risco']);
$pdf->campo('Temperatura', $d['temperatura'] . ' °C');
$pdf->campo('Pressão arterial', $d['pressao_arterial']);
$pdf->campo('Frequência cardíaca', $d['frequencia_cardiaca'] . ' bpm');
$pdf->campo('Frequência respiratória', $d['frequencia_respiratoria'] . ' irpm');
$pdf->campo('Glicemia', $d['glicemia'] . ' mg/dL');
$pdf->campo('Peso', $d['peso'] . ' kg');
$pdf->campo('Altura', $d['altura'] . ' m');
$pdf->campo('IMC', $d['imc']);
$pdf->campo('Alergias', $d['alergias']);
$pdf->campo('Comorbidades', $d['comorbidades']);
$pdf->campo('Observações', $d['observacoes']);
$pdf->linhaVazia();

$pdf->subtitulo('CONSULTA MÉDICA');
$pdf->campo('Médico(a)', $d['medico'] . ' - Conselho: ' . $d['numero_conselho']);
$pdf->campo('Data do atendimento', date('d/m/Y', strtotime($d['data_atendimento'])));
$pdf->campo('Horário final', substr($d['horario_final'], 0, 5));
$pdf->campo('Queixa principal', $d['queixa_principal']);
$pdf->campo('Relato de anamnese', $d['anamnese']);
$pdf->campo('CID', $d['cid']);
$pdf->campo('Diagnóstico', $d['diagnostico']);
$pdf->campo('Relato do diagnóstico', $d['relato_diagnostico']);
$pdf->campo('Medicamento para tratamento', $d['medicamento']);

$pdf->mostrar('atendimento_' . $d['id'] . '.pdf');
