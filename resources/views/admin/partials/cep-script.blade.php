{{--
    Preenchimento automático de endereço via ViaCEP.
    Basta adicionar data-cep ao campo de CEP e data-cep-* nos campos
    que devem ser preenchidos. O script é carregado em todo o painel,
    mas só age nas páginas que possuem o atributo data-cep.
--}}
<script>
(function () {
    'use strict';

    var cepUrl = "{{ route('cep.show', ['cep' => '__CEP__']) }}";

    function apenasDigitos(valor) {
        return (valor || '').replace(/\D/g, '');
    }

    function montarFeedback(form) {
        var feedback = form.querySelector('[data-cep-feedback]');

        if (!feedback) {
            feedback = document.createElement('small');
            feedback.setAttribute('data-cep-feedback', '');
            feedback.className = 'form-text d-block mt-1';
            var cepInput = form.querySelector('[data-cep]');
            if (cepInput && cepInput.parentNode) {
                cepInput.parentNode.appendChild(feedback);
            }
        }

        return feedback;
    }

    function avisar(form, mensagem, classe) {
        var feedback = montarFeedback(form);
        feedback.className = 'form-text d-block mt-1 ' + (classe || 'text-muted');
        feedback.textContent = mensagem;
    }

    function preencher(form, data) {
        [['rua', data.rua], ['bairro', data.bairro], ['cidade', data.cidade], ['uf', data.uf]].forEach(function (par) {
            var campo = form.querySelector('[data-cep-' + par[0] + ']');

            if (!campo) {
                return;
            }

            campo.value = par[1] || '';

            if (par[0] === 'uf') {
                campo.value = (par[1] || '').toUpperCase();
            }
        });
    }

    document.querySelectorAll('[data-cep]').forEach(function (cepInput) {
        var form = cepInput.closest('form');

        if (!form) {
            return;
        }

        var ultimoCep = '';
        var consultando = false;

        function buscar() {
            var cep = apenasDigitos(cepInput.value);

            if (cep.length === 0) {
                avisar(form, '', 'text-muted');
                return;
            }

            if (cep.length !== 8) {
                avisar(form, 'O CEP deve ter 8 dígitos.', 'text-danger');
                return;
            }

            if (consultando || cep === ultimoCep) {
                return;
            }

            consultando = true;
            cepInput.disabled = true;
            avisar(form, 'Buscando endereço...', 'text-muted');

            fetch(cepUrl.replace('__CEP__', cep), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data };
                    });
                })
                .then(function (resultado) {
                    if (!resultado.ok || !resultado.data || resultado.data.error) {
                        avisar(form, (resultado.data && resultado.data.error) || 'CEP não encontrado.', 'text-danger');
                        return;
                    }

                    preencher(form, resultado.data);
                    ultimoCep = cep;
                    avisar(form, 'Endereço preenchido pelo ViaCEP. Confira o número.', 'text-success');
                })
                .catch(function () {
                    avisar(form, 'Não foi possível consultar o CEP agora. Preencha o endereço manualmente.', 'text-danger');
                })
                .finally(function () {
                    consultando = false;
                    cepInput.disabled = false;
                });
        }

        cepInput.addEventListener('blur', buscar);
        cepInput.addEventListener('input', function () {
            if (apenasDigitos(this.value).length === 8) {
                buscar();
            }
        });
    });
})();
</script>
