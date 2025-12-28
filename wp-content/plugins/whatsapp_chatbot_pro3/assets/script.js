jQuery(document).ready(function($){
    const data = window.wcpData || {};
    const settings = data.settings || {};
    const questions = data.questions || [];
    const ajax = data.ajax_url;
    const nonce = data.nonce;
    const numero = settings.numero || '';
    const mensaje = settings.mensaje || '';
    const auto_open = settings.auto_open === '1' || settings.auto_open === 1 || settings.auto_open === true;
    const titulo = settings.titulo || 'Asistente Virtual';
    const color = settings.color || '#25D366';
    const position = settings.position || 'right';

    // Build UI
    const root = $('<div id="wcp-root" class="pos-'+position+'"></div>');
    const icon = $('<div id="wcp-icon" title="WhatsApp"></div>');
    const box = $('<div id="wcp-box" style="display:none;"><div class="wcp-header"></div><div class="wcp-body"></div><div class="wcp-footer"></div></div>');

    $('body').append(root);
    root.append(icon);
    root.append(box);
    $('#wcp-icon').css('background', color);
    $('.wcp-header').css('background', color).text(titulo);
    $('.wcp-footer').append('<button id="wcp-btn-whatsapp">Continuar en WhatsApp</button> <button id="wcp-restart">Reiniciar</button>');
    $('#wcp-btn-whatsapp').css('background', color);

    let idx = 0;
    let session_id = null;

    function showQuestion(){
        const body = $('.wcp-body');
        body.empty();
        if (idx >= questions.length){
            body.append($('<div class="wcp-end">Gracias. Puedes continuar en WhatsApp.</div>'));
            return;
        }
        const q = questions[idx];
        if (q.type === 'open'){
            body.append($('<div class="wcp-q"></div>').text(q.label));
            const input = $('<input type="text" class="wcp-input" placeholder="Escribe aquí...">');
            const btn = $('<button class="wcp-send">Enviar</button>');
            body.append(input); body.append(btn);
            btn.on('click', function(){
                const val = input.val().trim(); if (!val) return;
                saveAnswer(q.id, val, function(sess){
                    body.append($('<div class="wcp-user"></div>').text(val));
                    body.append($('<div class="wcp-bot"></div>').text('Registrado.'));
                    idx++; setTimeout(showQuestion, 500);
                });
            });
            input.on('keypress', function(e){ if(e.which===13){ btn.click(); }});
        } else if (q.type === 'choice'){
            body.append($('<div class="wcp-q"></div>').text(q.label));
            q.choices.forEach(function(c){
                const opt = $('<div class="wcp-choice"></div>').text(c);
                opt.on('click', function(){
                    saveAnswer(q.id, c, function(sess){
                        body.append($('<div class="wcp-user"></div>').text(c));
                        body.append($('<div class="wcp-bot"></div>').text('Seleccionado.'));
                        idx++; setTimeout(showQuestion, 300);
                    });
                });
                body.append(opt);
            });
        }
        body.scrollTop(body.prop("scrollHeight"));
    }

    function saveAnswer(question_id, answer, cb){
        $.post(ajax, { action:'wcp_save_answer', nonce:nonce, question_id:question_id, answer:answer, session_id:session_id }, function(res){
            if (res && res.success){
                session_id = res.data.session_id;
                if (cb) cb(session_id);
            } else {
                alert('Error al guardar respuesta');
            }
        }, 'json');
    }

    $('#wcp-icon').on('click', function(){ $('#wcp-box').show(); $('#wcp-icon').hide(); showQuestion(); });

    $('#wcp-restart').on('click', function(){ idx=0; session_id=null; showQuestion(); });

    $('#wcp-btn-whatsapp').on('click', function(){
        if (!numero){ alert('Número no configurado'); return; }
        if (!session_id){
            // if no session yet, open basic message
            const url = 'https://wa.me/' + numero + '?text=' + encodeURIComponent(mensaje);
            window.open(url, '_blank'); return;
        }
        // fetch session summary from server and open wa.me with assembled message
        $.get(ajax + '?action=wcp_get_session_summary&nonce=' + nonce + '&session_id=' + encodeURIComponent(session_id), function(res){
            if (res && res.success){
                const full = res.data.message + "\n\n" + mensaje;
                const url = 'https://wa.me/' + numero + '?text=' + encodeURIComponent(full);
                window.open(url, '_blank');
            } else {
                alert('No se pudo obtener resumen. Abriendo mensaje básico.');
                const url = 'https://wa.me/' + numero + '?text=' + encodeURIComponent(mensaje);
                window.open(url, '_blank');
            }
        }, 'json');
    });

    if (auto_open){ setTimeout(function(){ $('#wcp-box').show(); $('#wcp-icon').hide(); showQuestion(); }, 600); }
});
document.addEventListener("DOMContentLoaded", function() {
    // Crear el botón flotante
    const btn = document.createElement("div");
    btn.classList.add("wcp-whatsapp-icon");

    // Ícono SVG de WhatsApp
    btn.innerHTML = '<img src="https://cdn.jsdelivr.net/gh/simple-icons/simple-icons/icons/whatsapp.svg" alt="WhatsApp Chat">';

    // Insertar en el body
    document.body.appendChild(btn);

    // Acción al hacer clic (abrir chatbox del plugin)
    btn.addEventListener("click", function() {
        let chatbox = document.querySelector(".wcp-chatbox");
        if(chatbox){
            chatbox.style.display = (chatbox.style.display === "block") ? "none" : "block";
        } else {
            alert("Aquí se abrirá el chatbot.");
        }
    });
});
