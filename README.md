# Feed Engine

**Feed Engine** é um plugin de alta performance para WordPress, desenvolvido para automatizar a ingestão de conteúdos via feeds RSS com um sistema inteligente de filtragem por palavras-chave.

## 🚀 Objetivo
O projeto nasceu da necessidade de curadoria automatizada para o setor de combustíveis, mas foi arquitetado para ser agnóstico a nichos. Ele monitora feeds, filtra posts com base em termos predefinidos e os importa como rascunhos para revisão manual.

## 🛠️ Stack Técnica
- **WordPress:** 7.0+
- **PHP:** 8.4.16+ (Utilizando visibilidade assimétrica e type hinting moderno)
- **Database:** MySQL 8.0
- **Architecture:** OOP, Singleton Pattern, PSR-4 Namespacing

## 📁 Estrutura do Projeto
- `/src`: Lógica central do plugin (Core, Fetcher, Admin).
- `/assets`: Recursos de interface (CSS/JS).
- `feed-engine.php`: Arquivo principal e bootstrapper.

## ✒️ Autor
* **Ricardo Moreti** - *Desenvolvedor Principal* - [RM Software](https://github.com/ricardomoreti)

## 📄 Licença
Este projeto está licenciado sob a licença GPL v2.0 ou posterior.