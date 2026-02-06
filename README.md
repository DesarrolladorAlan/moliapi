# Por si lo quieren ver en el Diagrams.io
Table tipo_documento {
  id integer [pk]
  tipo string
}
 
Table usuario {
  id integer [pk]
  user varchar2
  password_hashed varchar2
  estado varchar2
}

Table perfil_ciudadano {
  id integer [pk]
  id_usuario integer
  id_tipo_doc integer
  nro_doc varchar2
  mail varchar2
  telefono varchar2
  nombre varchar2
  paterno varchar2
  materno varchar2
  pais varchar2
  fecha_nacimiento date
  sexo varchar2
  razon_social varchar2
}

Table tramite {
  id integer [pk]
  codigo_expediente varchar2
  fecha_creacion datetime
  asunto varchar2
  destacado bool // default false 
  vencido bool // default false
  id_tipo_tramite integer
  id_estado_tramite integer 
  id_origen integer 
}

Table notificacion_casilla {
  id integer [pk]
  id_usuario integer [note: 'Dueño de la casilla']
  id_tramite integer [note: 'Link al expediente']
  asunto varchar2 [note: 'Título del mensaje']
  cuerpo_mensaje text [note: 'Contenido HTML/Texto del comunicado']
  fecha_envio datetime [default: `now()`]
  fecha_lectura datetime [note: 'NULL = No leído. Timestamp = Leído']
  eliminado boolean [default: false, note: 'Para la papelera']
  destacado boolean [default: false, note: 'Para favoritos']
}

Table log_signin {
  id integer [pk]
  codigo varchar2
  id_usuario integer [pk]
  estado boolean
}

Ref: notificacion_casilla.id_usuario > usuario.id
Ref: notificacion_casilla.id_tramite > tramite.id 
Ref: log_signin.id_usuario > usuario.id
Ref: perfil_ciudadano.id_usuario - usuario.id
Ref: perfil_ciudadano.id_tipo_doc > tipo_documento.id 
