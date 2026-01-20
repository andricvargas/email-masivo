import pandas as pd
import smtplib
import traceback
import os
from email.mime.multipart import MIMEMultipart
from email.mime.text import MIMEText
from email.mime.base import MIMEBase
from email.mime.image import MIMEImage
from email import encoders

# Configuración SMTP Office 365
smtp_server = 'smtp.office365.com'
smtp_port = 587
usuario = 'coordinaciones@senace.gob.pe'
contrasena = 'Coordinacioneci@2024'

# Carga el archivo excel (ajusta nombre y ruta)
df = pd.read_excel('Correos.xlsx')

cuerpo_template = """
Estimado(a)

Previo cordial saludo, en nombre del Servicio Nacional de Certificación Ambiental para las Inversiones Sostenibles (Senace), es grato invitarlo a participar en la “<strong>REUNIÓN DE RETROALIMENTACIÓN CON ACTORES CLAVES EN EL PROCESO DE CERTIFICACIÓN AMBIENTAL A CARGO DEL SENACE</strong>”, que se llevará a cabo el <strong>viernes 28 de noviembre DEL 2025, de 10:00 A 11:30 horas</strong>, en la sede institucional ubicada en 🗺️ Av. Rivera Navarrete N° 791, distrito San Isidro, Lima.

El encuentro tiene por objetivo generar un espacio de diálogo y retroalimentación entre el Senace y <u>titulares de proyectos del subsector Minería</u>, mediante la presentación de los principales resultados de la actual gestión institucional y la recopilación de aportes, sugerencias y percepciones orientadas a identificar oportunidades de mejora en el servicio de certificación ambiental. 

Para formalizar su inscripción y la de un representante adicional de su institución, agradeceremos completar el formulario disponible en el siguiente enlace:

🔗 <strong> Enlace de registro: <a href="https://forms.office.com/r/dm8upmcbWr">https://forms.office.com/r/dm8upmcbWr</a> </strong>

Para mayor detalle, se adjunta la programación de la reunión. Asimismo, ante cualquier consulta o coordinación, puede comunicarse al 📞990992449.

Esperamos contar con su gentil participación.

Atentamente,
<br>
<img src="cid:firma_senace" alt="Firma Senace">
""".strip()

firma_path = 'Imagen1.jpg'
firma_cid = 'firma_senace'
firma_bytes = None
if os.path.exists(firma_path):
    with open(firma_path, 'rb') as f:
        firma_bytes = f.read()
else:
    print(f"Aviso: no se encontró la firma en {firma_path}.")

try:
    print("Iniciando conexión SMTP…")
    with smtplib.SMTP(smtp_server, smtp_port, timeout=30) as server:
        server.set_debuglevel(1)  # imprime el intercambio SMTP en consola
        server.ehlo()
        server.starttls()
        server.ehlo()
        print("Autenticando…")
        server.login(usuario, contrasena)
        print("Autenticado correctamente, iniciando envío de correos.")
        
        asunto = "📢SENACE: Invitación a la “Reunión de Retroalimentación con Actores Clave en el Proceso de Certificación Ambiental a cargo del Senace”"
        total_registros = len(df)
        enviados = []
        no_enviados = []

        for index, row in df.iterrows():
            destinatario = row['Correos']
            nombre = row['nombre'] if 'nombre' in row and not pd.isna(row['nombre']) else 'participante'
            nombre_upper = nombre.strip().upper()
            cuerpo = cuerpo_template.format(nombre=nombre_upper)
            cuerpo_html = cuerpo.replace('\n\n', '\n<br>\n').replace('\n', '<br>')
            archivo_adjunto = row['adjunto'] if not pd.isna(row['adjunto']) else None

            mensaje = MIMEMultipart()
            mensaje['From'] = usuario
            mensaje['To'] = destinatario
            mensaje['Subject'] = asunto
            mensaje.attach(MIMEText(cuerpo_html, 'html'))

            if firma_bytes:
                firma_img = MIMEImage(firma_bytes)
                firma_img.add_header('Content-ID', f'<{firma_cid}>')
                firma_img.add_header('Content-Disposition', 'inline', filename=os.path.basename(firma_path))
                mensaje.attach(firma_img)

            if archivo_adjunto and isinstance(archivo_adjunto, str):
                try:
                    with open(archivo_adjunto, "rb") as attachment:
                        part = MIMEBase("application", "octet-stream")
                        part.set_payload(attachment.read())
                    encoders.encode_base64(part)
                    part.add_header("Content-Disposition", f"attachment; filename={archivo_adjunto}")
                    mensaje.attach(part)
                except Exception as e:
                    print(f'Error al adjuntar archivo {archivo_adjunto}: {e}')

            try:
                print(f'Enviando correo a {destinatario} (fila {index})…')
                server.sendmail(usuario, destinatario, mensaje.as_string())
                enviados.append(destinatario)
                print(f'Correo enviado a: {destinatario}')
            except Exception:
                print(f'Error al enviar a {destinatario}')
                no_enviados.append(destinatario)
                traceback.print_exc()

        print(f'\nResumen de envío: {len(enviados)}/{total_registros} correos enviados correctamente.')
        if enviados:
            print(f'Correos enviados: {", ".join(enviados)}')
        if no_enviados:
            print(f'Correos con error: {", ".join(no_enviados)}')
except Exception as e:
    print(f"Error en conexión SMTP o envío: {e}")
    traceback.print_exc()
