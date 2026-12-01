// js/app.js — módulo de presentación. Solo arma el formulario, muestra el listado ya armado
// y muestra los mensajes que devuelve el servidor.
// Regla: AGENTS.md §5 (js/app.js e index.html: la validación NO es fuente de verdad),
//        D-01 (mismo texto del servidor), D-02 / RN-007 (el orden viene resuelto: acá no se reordena),
//        RN-004 / CA-3 (solo los comentarios ofrecen "Responder": las respuestas no se responden).

const API_URL = 'api/comments.php';

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('commentForm').addEventListener('submit', alEnviarComentario);
    loadComments();
});

function alEnviarComentario(evento) {
    evento.preventDefault();
    const form = evento.target;
    const payload = {
        autor: form.author.value,
        contenido: form.content.value,
    };
    submitComment(payload, form, 'crear');
}

function loadComments() {
    fetch(`${API_URL}?accion=listar`)
        .then((r) => r.json())
        .then((data) => {
            if (!data.ok) {
                showMessage(data.mensaje, 'error');
                return;
            }
            renderComments(data.datos.conversacion);
        })
        .catch(() => showMessage('No se pudo cargar la conversación', 'error'));
}

function submitComment(payload, form, accion) {
    fetch(`${API_URL}?accion=${accion}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
    })
        .then((r) => r.json())
        .then((data) => {
            showMessage(data.mensaje, data.ok ? 'success' : 'error');
            if (data.ok) {
                loadComments();
                if (form) form.reset();
            }
        })
        .catch(() => showMessage('No se pudo enviar', 'error'));
}

function renderComments(conversacion) {
    const contenedor = document.getElementById('commentsContainer');
    contenedor.innerHTML = '';
    document.getElementById('commentCount').textContent = `(${conversacion.length})`;

    if (conversacion.length === 0) {
        const vacio = document.createElement('p');
        vacio.className = 'empty-state';
        vacio.textContent = 'Aún no hay comentarios';
        contenedor.appendChild(vacio);
        return;
    }

    conversacion.forEach((comentario) => {
        contenedor.appendChild(armarTarjetaComentario(comentario));
    });
}

function armarTarjetaComentario(comentario) {
    const tarjeta = document.createElement('div');
    tarjeta.className = 'comment-card';

    const cabecera = document.createElement('div');
    cabecera.className = 'comment-header';

    const autor = document.createElement('span');
    autor.className = 'comment-author';
    autor.textContent = comentario.autor;   // textContent: el contenido no se interpreta como HTML

    const fecha = document.createElement('span');
    fecha.className = 'comment-date';
    fecha.textContent = new Date(comentario.fechaCreacion).toLocaleString();

    const texto = document.createElement('p');
    texto.textContent = comentario.contenido;

    const acciones = document.createElement('div');
    acciones.className = 'comment-actions';
    const botonResponder = document.createElement('button');
    botonResponder.type = 'button';
    botonResponder.className = 'btn-reply';
    botonResponder.textContent = 'Responder';
    botonResponder.addEventListener('click', () => mostrarFormularioRespuesta(tarjeta, comentario));
    acciones.appendChild(botonResponder);

    const respuestas = document.createElement('div');
    respuestas.className = 'comment-replies';
    comentario.respuestas.forEach((respuesta) => {
        respuestas.appendChild(armarTarjetaRespuesta(respuesta));
    });

    tarjeta.append(cabecera, texto, acciones, respuestas);
    cabecera.append(autor, fecha);
    return tarjeta;
}

function armarTarjetaRespuesta(respuesta) {
    const tarjeta = document.createElement('div');
    tarjeta.className = 'comment-card comment-reply';

    const cabecera = document.createElement('div');
    cabecera.className = 'comment-header';

    const autor = document.createElement('span');
    autor.className = 'comment-author';
    autor.textContent = respuesta.autor;

    const fecha = document.createElement('span');
    fecha.className = 'comment-date';
    fecha.textContent = new Date(respuesta.fechaCreacion).toLocaleString();

    const texto = document.createElement('p');
    texto.textContent = respuesta.contenido;

    tarjeta.append(cabecera, texto);
    cabecera.append(autor, fecha);
    return tarjeta;
}

function mostrarFormularioRespuesta(tarjeta, comentario) {
    const existente = tarjeta.querySelector('.reply-form');
    if (existente) {
        existente.remove();
        return;
    }

    const form = document.createElement('form');
    form.className = 'reply-form';

    const grupoAutor = document.createElement('div');
    grupoAutor.className = 'form-group';
    const etiquetaAutor = document.createElement('label');
    etiquetaAutor.textContent = 'Nombre:';
    const inputAutor = document.createElement('input');
    inputAutor.type = 'text';
    inputAutor.placeholder = 'Tu nombre';
    grupoAutor.append(etiquetaAutor, inputAutor);

    const grupoTexto = document.createElement('div');
    grupoTexto.className = 'form-group';
    const etiquetaTexto = document.createElement('label');
    etiquetaTexto.textContent = 'Respuesta:';
    const areaTexto = document.createElement('textarea');
    areaTexto.rows = 2;
    areaTexto.placeholder = 'Respondé a este comentario...';
    grupoTexto.append(etiquetaTexto, areaTexto);

    const pista = document.createElement('p');
    pista.className = 'reply-hint';
    pista.textContent = `Respondiendo a ${comentario.autor}`;

    const acciones = document.createElement('div');
    acciones.className = 'reply-form-actions';
    const botonEnviar = document.createElement('button');
    botonEnviar.type = 'submit';
    botonEnviar.className = 'btn-primary';
    botonEnviar.textContent = 'Responder';
    const botonCancelar = document.createElement('button');
    botonCancelar.type = 'button';
    botonCancelar.className = 'btn-cancel';
    botonCancelar.textContent = 'Cancelar';
    botonCancelar.addEventListener('click', () => form.remove());
    acciones.append(botonEnviar, botonCancelar);

    form.append(grupoAutor, grupoTexto, pista, acciones);
    form.addEventListener('submit', (evento) => {
        evento.preventDefault();
        submitComment(
            { idComentarioPadre: comentario.id, autor: inputAutor.value, contenido: areaTexto.value },
            form,
            'responder'
        );
    });
    tarjeta.appendChild(form);
}

function showMessage(text, type) {
    const seccion = document.querySelector('.comments-list');
    const existente = seccion.querySelector(`.${type}-message`);
    if (existente) {
        existente.remove();
    }
    const mensaje = document.createElement('p');
    mensaje.className = `${type}-message`;
    mensaje.textContent = text;
    seccion.insertBefore(mensaje, seccion.querySelector('#commentsContainer'));
}
