#!/usr/bin/env python3
"""
Script de extração e higienização dos cadastros de pacientes das 19 UBSs de Teotônio Vilela - AL.
Lê as planilhas .xlsx em referencia/ubs e gera database/data/pacientes_extraidos.json.
"""

import openpyxl
import glob
import os
import json
import re
import datetime

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PROJECT_DIR = os.path.dirname(BASE_DIR)
UBS_DIR = os.path.join(PROJECT_DIR, 'referencia', 'ubs')
DATA_DIR = os.path.join(BASE_DIR, 'data')

os.makedirs(DATA_DIR, exist_ok=True)
OUTPUT_FILE = os.path.join(DATA_DIR, 'pacientes_extraidos.json')

# Mapeamento canônico das 19 UBSs municipais
UBS_MAPPING = {
    'UBS 01.xlsx': 'UBS 01 - Centro de Saúde Manuel A. de Santana',
    'UBS 02.xlsx': 'UBS 02 - Centro de Saúde Teotônio Vilela',
    'UBS 03.xlsx': 'USF 03 - Maria Lopes de Lima (Maria Cassimiro)',
    'UBS 04.xlsx': 'USF 04 - Francisca Assis Borges Pereira',
    'UBS 05.xlsx': 'USF 05 - Sineide Freire Monteiro',
    'UBS 06.xlsx': 'UBS 06 - Universitário Sérgio Celestino da Paixão Júnior',
    'UBS 07.xlsx': 'USF 07 - Jumelícia M. Conceição',
    'UBS 08.xlsx': 'USF 08 - Gulandim',
    'UBS 09.xlsx': 'USF 09 - Água de Meninos',
    'UBS 10.xlsx': 'USF 10 - Imburi do Inácio',
    'UBS 11.xlsx': 'USF 11 - Ten. José Albino',
    'UBS 12.xlsx': 'USF 12 - Manoel Jacinto G. da Silva',
    'UBS 13.xlsx': 'USF 13 - José Belarmino Soares',
    'UBS 14.xlsx': 'USF 14 - Celestrina Maria Dias',
    'UBS 15.xlsx': 'PSF 15 - Neuza Josefa do Nascimento Firmino',
    'UBS 16.xlsx': 'USF 16 - João Lourival de Souza',
    'UBS 17.xlsx': 'UBS 17 - Unidade Básica de Saúde 17',
    'UBS 18.xlsx': 'UBS 18 - Matão do Roberto',
    'UBS 19.xlsx': 'USF 19 - Sandra Maria da Silva',
}

def clean_digits(val):
    if val is None:
        return ""
    return re.sub(r'\D', '', str(val))

def main():
    files = sorted(glob.glob(os.path.join(UBS_DIR, '*.xlsx')))
    if not files:
        print(f"Nenhum arquivo encontrado em {UBS_DIR}")
        return

    print(f"Iniciando extração de {len(files)} planilhas de UBS...")
    start_time = datetime.datetime.now()

    pacientes = []
    seen_cpfs = {} # cpf -> index in pacientes list

    total_lidos = 0
    duplicatas_cpf = 0

    for f in files:
        fname = os.path.basename(f)
        ubs_nome = UBS_MAPPING.get(fname, fname)

        wb = openpyxl.load_workbook(f, read_only=True)
        sheet = wb.active
        rows = list(sheet.iter_rows(values_only=True))

        # Encontra o cabeçalho na planilha
        header_idx = None
        for idx, r in enumerate(rows[:25]):
            if r and any('CPF/CNS' in str(x) for x in r if x is not None):
                header_idx = idx
                break

        if header_idx is None:
            print(f"Cabeçalho não localizado no arquivo: {fname}")
            continue

        for r in rows[header_idx + 1:]:
            if not any(r):
                continue

            total_lidos += 1

            # Colunas da planilha:
            # 3: Endereço, 4: CPF/CNS, 5: Nome, 7: Sexo, 9: Data de nascimento,
            # 10: Celular, 11: Residencial, 12: Contato
            end_raw = str(r[3]).strip() if len(r) > 3 and r[3] else None
            doc_digits = clean_digits(r[4] if len(r) > 4 else None)
            nome_raw = str(r[5]).strip() if len(r) > 5 and r[5] else None
            sexo_raw = str(r[7]).strip() if len(r) > 7 and r[7] else None
            dt_raw = r[9] if len(r) > 9 else None
            cel = str(r[10]).strip() if len(r) > 10 and r[10] and str(r[10]).strip() != '-' else None
            res = str(r[11]).strip() if len(r) > 11 and r[11] and str(r[11]).strip() != '-' else None
            con = str(r[12]).strip() if len(r) > 12 and r[12] and str(r[12]).strip() != '-' else None

            # Normalização de CPF ou CNS
            cpf = None
            cns = None
            if len(doc_digits) == 11:
                cpf = doc_digits
            elif len(doc_digits) == 15:
                cns = doc_digits

            # Normalização de Data de Nascimento
            dt_nasc = None
            if isinstance(dt_raw, (datetime.datetime, datetime.date)):
                dt_nasc = dt_raw.strftime('%Y-%m-%d')
            elif dt_raw:
                s = str(dt_raw).strip()
                if '/' in s:
                    parts = s.split('/')
                    if len(parts) == 3:
                        dt_nasc = f"{parts[2]}-{parts[1]}-{parts[0]}"
                elif '-' in s:
                    dt_nasc = s[:10]

            # Normalização de Sexo
            sexo = 'Outro'
            if sexo_raw:
                s_lower = sexo_raw.lower()
                if s_lower.startswith('m'):
                    sexo = 'M'
                elif s_lower.startswith('f'):
                    sexo = 'F'

            # Normalização de Telefones (prioridade: Celular -> Contato -> Residencial)
            phones = []
            for p in [cel, con, res]:
                if p and p not in phones:
                    phones.append(p)

            tel1 = phones[0] if len(phones) > 0 else 'Não informado'
            tel2 = phones[1] if len(phones) > 1 else None

            registro = {
                'ubs_nome': ubs_nome,
                'ubs_arquivo': fname,
                'nome_completo': nome_raw,
                'cpf': cpf,
                'cns': cns,
                'data_nascimento': dt_nasc,
                'sexo': sexo,
                'endereco': end_raw,
                'telefone_1': tel1,
                'telefone_2': tel2,
            }

            # Deduplicação de CPF: se já existir, atualiza com a informação mais recente
            if cpf:
                if cpf in seen_cpfs:
                    idx_existente = seen_cpfs[cpf]
                    pacientes[idx_existente] = registro
                    duplicatas_cpf += 1
                    continue
                seen_cpfs[cpf] = len(pacientes)

            pacientes.append(registro)

    print(f"Gravando {len(pacientes)} registros no arquivo {OUTPUT_FILE}...")
    with open(OUTPUT_FILE, 'w', encoding='utf-8') as out_f:
        json.dump(pacientes, out_f, ensure_ascii=False, indent=2)

    elapsed = (datetime.datetime.now() - start_time).total_seconds()
    print(f"Extração concluída com sucesso em {elapsed:.2f}s!")
    print(f"Total de linhas lidas: {total_lidos}")
    print(f"Duplicatas de CPF tratadas: {duplicatas_cpf}")
    print(f"Total de pacientes únicos gerados: {len(pacientes)}")

if __name__ == '__main__':
    main()
