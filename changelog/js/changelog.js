/**
 * JavaScript para o plugin Changelog
 */
// Wrapper para namespace do plugin
var changelog = {
    // Funções de suporte para a interface AJAX
    init: function() {
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Plugin Changelog inicializado');
            
            // Adicionar event listener ao botão de exportação
            var exportBtn = document.getElementById('exportCsvBtn');
            if (exportBtn) {
                exportBtn.addEventListener('click', changelog.exportToCSV);
            }
        });
    },

    // Nova função de exportação CSV
    exportToCSV: function() {
        try {
            const urlParams = new URLSearchParams(window.location.search);
            const search = urlParams.get('search') || '';
            const sort = urlParams.get('sort') || 'data';
            const order = urlParams.get('order') || 'DESC';
            
            // Mostrar feedback visual no botão
            const exportBtn = document.getElementById('exportCsvBtn');
            if (exportBtn) {
                exportBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>&nbsp;Exportando...';
                exportBtn.classList.add('disabled');
            }
            
            // Criar URL para exportação
            const currentPath = window.location.pathname;
            const exportUrl = currentPath + '?export=1&search=' + encodeURIComponent(search) + 
                '&sort=' + encodeURIComponent(sort) + 
                '&order=' + encodeURIComponent(order);
            
            // Criar um iframe invisível para realizar o download sem abrir nova aba
            const iframe = document.createElement('iframe');
            iframe.style.display = 'none';
            iframe.src = exportUrl;
            document.body.appendChild(iframe);
            
            // Remover o iframe após o carregamento
            iframe.onload = function() {
                setTimeout(function() {
                    document.body.removeChild(iframe);
                }, 1000);
            };
            
            // Restaurar o botão após um tempo
            setTimeout(function() {
                if (exportBtn) {
                    exportBtn.innerHTML = '<i class="fas fa-file-csv"></i>&nbsp;Exportar CSV';
                    exportBtn.classList.remove('disabled');
                }
            }, 1500);
        } catch (error) {
            console.error('Erro na exportação:', error);
            alert('Erro ao exportar para CSV: ' + error.message);
            
            const exportBtn = document.getElementById('exportCsvBtn');
            if (exportBtn) {
                exportBtn.innerHTML = '<i class="fas fa-file-csv"></i>&nbsp;Exportar CSV';
                exportBtn.classList.remove('disabled');
            }
        }
    },

    // Funções auxiliares para formatação
    getEstadoClass: function(estado) {
        switch (estado) {
            case 'planejado': return 'bg-blue-lt';
            case 'em_andamento': return 'bg-yellow-lt';
            case 'concluido': return 'bg-green-lt';
            case 'cancelado': return 'bg-red-lt';
            default: return 'bg-secondary';
        }
    },

    getEstadoText: function(estado) {
        switch (estado) {
            case 'planejado': return 'Planejado';
            case 'em_andamento': return 'Em andamento';
            case 'concluido': return 'Concluído';
            case 'cancelado': return 'Cancelado';
            default: return estado;
        }
    },

    getTipoText: function(tipo) {
        switch (tipo) {
            case 'correcao': return 'Correção';
            case 'melhoria': return 'Melhoria';
            case 'implementacao': return 'Implementação';
            case 'atualizacao': return 'Atualização';
            default: return tipo;
        }
    },
    
    getTipoClass: function(tipo) {
        switch (tipo) {
            case 'correcao': return 'tipo-correcao';
            case 'melhoria': return 'tipo-melhoria';
            case 'implementacao': return 'tipo-implementacao';
            case 'atualizacao': return 'tipo-atualizacao';
            default: return '';
        }
    },

    getTipoMudancaText: function(tipo_mudanca) {
        return tipo_mudanca === 'fixa' ? 'Fixa' : 'Temporária';
    },
    
    getTipoMudancaClass: function(tipo_mudanca) {
        return tipo_mudanca === 'fixa' ? 'mudanca-fixa' : 'mudanca-temporaria';
    },

    getTipoOrigemText: function(tipo_origem) {
        switch (tipo_origem) {
            case 'plugin_criado': return 'Via Plugin Criado';
            case 'plugin_marketplace': return 'Via Plugin Marketplace';
            case 'arquivo_core': return 'Via Arquivo Core';
            case 'servidor': return 'Via Servidor';
            case 'plugin': return 'Via Plugin Criado'; // Para compatibilidade
            default: return tipo_origem;
        }
    },
    
    getTipoOrigemClass: function(tipo_origem) {
        switch (tipo_origem) {
            case 'plugin_criado': return 'origem-plugin-criado';
            case 'plugin_marketplace': return 'origem-plugin-marketplace';
            case 'arquivo_core': return 'origem-arquivo-core';
            case 'servidor': return 'origem-servidor';
            case 'plugin': return 'origem-plugin-criado'; // Para compatibilidade
            default: return '';
        }
    }
};

// Inicializar o plugin quando o documento carregar
changelog.init();