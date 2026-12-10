# e4auditoriamedica.com.br

Site institucional da e4 auditoria médica.

- `public_html/`: o site, exatamente como vai ao ar.
- `scripts/deploy.sh`: publicação automática no servidor (cron do cPanel a cada 15 minutos).
- `CLAUDE.md`: regras para quem edita o site (marca, técnica, texto).

Para alterar o site: editar os arquivos em `public_html/`, fazer commit e push na branch `main`. O site atualiza sozinho em até 15 minutos.
