<?php

return [
    'back_link' => 'Volver a AventuraBike',
    'title' => 'Alquiler de Bicicletas Aventura Bike',
    'subtitle' => 'Aventura Bike Bicycle Rental',
    'form_intro' => 'Para continuar con la reserva, rellena el formulario con el día de inicio, día de fin, modelo y talla de la bicicleta que deseas alquilar.',
    'important' => 'Importante',
    'saturday_hours' => 'Los sábados abrimos solo hasta el mediodía',
    'sunday_closed' => 'Domingos cerrado',
    'pickup_option' => 'Existe la posibilidad de recoger la bicicleta el día anterior si el inicio es en domingo.',
    'saturday_time' => 'Sábados hasta las 13:00',
    'contact_info' => 'Ante cualquier duda, puedes <strong>enviar un <a href="https://wa.me/34950013448" target="_blank" class="text-green-700 underline">mensaje de WhatsApp</a> o llamar al <a href="tel:950013448" class="text-blue-700 underline">950 013 448</a></strong>.',
    'see_models' => 'Pincha aquí para ver los modelos',
    'recogida' => 'HACER LA RESERVA CON 2 HORAS MINIMO DE ANTELACIÓN A LA RECOGIDA DE LA BICICLETA',

    // Campos del formulario
    'name' => 'Nombre',
    'surname' => 'Apellidos',
    'email' => 'Correo electrónico',
    'phone' => 'Teléfono',
    'dni' => 'DNI',
    'address' => 'Dirección',
    'dni_images' => 'Imágenes del DNI (puedes subir varias)',
    'dni_images_hint' => 'Por delante y por detrás.',
    'photos_again' => 'Vuelve a elegir las fotos: no se guardan hasta que se envía la reserva.',
    'notes' => 'Observaciones',
    'bicycles_to_rent' => 'Bicicletas a alquilar',

    // Campos de bicicletas
    'size' => 'Talla',
    'select_size' => 'Seleccionar talla',
    'type' => 'Tipo',
    'select_type' => 'Seleccionar tipo',
    'quantity' => 'Cantidad',
    'select_quantity' => 'Seleccionar cantidad',
    'start_date' => 'Fecha de inicio',
    'end_date' => 'Fecha de fin',
    'add_bike' => 'Añadir otra bicicleta',
    'bicycle' => 'Bicicleta',
    'remove' => 'Quitar',
    'available' => 'Disponible en esas fechas.',
    'to_confirm' => 'Esta te la tenemos que confirmar: envía la reserva y nos pondremos en contacto contigo.',

    // Condiciones
    'toggle_terms' => 'Ver / Ocultar Condiciones Generales del Alquiler',
    'accept_terms' => 'He leído y acepto las Condiciones Generales del Alquiler.',
    'general_terms_text' => '
    <strong>CONDICIONES GENERALES DEL ALQUILER DE MATERIAL</strong><br><br>
    1.- Queda prohibido el alquiler de material a los menores de dieciocho (18) años de edad. La contratación del alquiler para los menores de dieciocho (18) años de edad requerirá del consentimiento de sus representantes legales.<br><br>
    2.- Es obligatorio contestar a todas las preguntas contenidas en el formulario, de forma que la prestación de los servicios ofertados y el suministro y alquiler de material queda supeditado al cumplimiento de esta obligación.<br><br>
    3.- El usuario del material alquilado queda obligado a la custodia, conservación y devolución del material que se le entregue, siendo directamente responsable de su deterioro y de los daños derivados de su pérdida y robo, así como de todos aquellos que excedan de su desgaste normal conforme a un uso idóneo y diligente según su destino.<br><br>
    4.- El usuario o, en su caso, su representante legal queda expresamente informado y conoce que la práctica del deporte constituye una práctica deportiva que entraña un riesgo cierto de sufrir caídas o lesiones, que pueden verse acrecentados entre otros factores por la edad y condiciones físicas de los usuarios, la adecuada utilización del material, las circunstancias climatológicas y el estado del terreno, por lo que la estación no asume responsabilidad alguna por las lesiones que pueda sufrir con ocasión de la práctica de este deporte y del uso del material alquilado.<br><br>
    <strong>Tratamiento de datos personales:</strong> Conforme a lo previsto en la Ley orgánica 15/1999, de 13 de diciembre, de protección de datos de carácter personal, y de los reglamentos dictados en su desarrollo, por la firma del presente documento se le informa y presta expresamente su consentimiento para que los datos de carácter personal propios o de su representado que de forma voluntaria se facilitan a Aventura Bike S.C. tales como nombre, apellidos, documento nacional de identidad/tarjeta de residente/NIF, fecha de nacimiento, nacionalidad, sexo, dirección postal y/o electrónica, teléfono, persona de contacto, datos bancarios, así como los que se recaben adicionalmente por tal causa pasen a formar parte, según corresponda, a nuestros ficheros.
    ',

    
    // Botones
    'cancel' => 'Cancelar',
    'submit_booking' => 'Enviar Reserva',
    'sending' => 'Enviando…',

    // Después de enviar
    'booking_sent' => '¡Reserva enviada!',
    'booking_sent_text' => 'Pronto recibirás un correo de confirmación. Si no lo ves, mira en la carpeta de correo no deseado.',
    'book_again' => 'Hacer otra reserva',
    'booking_error' => 'No hemos podido guardar la reserva. Inténtalo otra vez o llámanos al 950 01 34 48.',
    'booking_repeated' => 'Esta reserva ya se había enviado, o la página llevaba mucho tiempo abierta. Si te ha llegado el correo de confirmación no tienes que hacer nada; si no, vuelve a enviarla.',

    // Datos que faltan o no valen
    'dni_incomplete' => 'Escribe el número completo de tu DNI o pasaporte.',
    'booking_errors' => [
        'required' => 'Falta algún dato por rellenar.',
        'email.email' => 'El correo electrónico no es válido.',
        'telefono.min' => 'El teléfono no es válido.',
        'max' => 'Alguno de los datos es demasiado largo.',
        'acepta_condiciones.accepted' => 'Debes aceptar las condiciones generales del alquiler para continuar.',
        'bicicletas.required' => 'Debes añadir al menos una bicicleta para la reserva.',
        'bicicletas.*.talla.required' => 'Por favor, selecciona la talla de la bicicleta.',
        'bicicletas.*.tipo.required' => 'Por favor, selecciona el tipo de bicicleta.',
        'bicicletas.*.cantidad.required' => 'Indica cuántas bicicletas deseas alquilar.',
        'bicicletas.*.fecha_inicio.required' => 'Debes indicar la fecha de inicio del alquiler.',
        'bicicletas.*.fecha_inicio.after_or_equal' => 'La fecha de inicio ya ha pasado.',
        'bicicletas.*.fecha_fin.required' => 'Debes indicar la fecha de fin del alquiler.',
        'bicicletas.*.fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
        'imagenes_dni.required' => 'Debes subir al menos una imagen del DNI.',
        'imagenes_dni.max' => 'Puedes subir como mucho :max imágenes del DNI.',
        'imagenes_dni.*.uploaded' => 'Una de las fotos del DNI pesa demasiado. Prueba con otra más pequeña.',
        'imagenes_dni.*.max' => 'Una de las fotos del DNI pesa demasiado. Prueba con otra más pequeña.',
        'imagenes_dni.*.image' => 'Las imágenes del DNI deben ser fotos en formato JPG, PNG o WEBP.',
        'imagenes_dni.*.mimes' => 'Las imágenes del DNI deben ser fotos en formato JPG, PNG o WEBP.',
    ],

    // Español
    'mtb_29' => 'MTB 29” – 25€/día',
    'mtb_26' => 'MTB 26” – 15€/día',
    'road' => 'Carretera – 25€/día',
    'electric' => 'Eléctricas – 45€/día',
    'electric-doble' => 'Eléctricas Dobles – 65€/día',
    'city' => 'Paseo',
    'model' => 'Modelo',
    'size' => 'Talla',
    'price' => 'Precio',
    'availability_note' => 'Las bicicletas se darán dependiendo de la disponibilidad. En caso de no tener el modelo específico, se proporcionará otro modelo equivalente.',
    'stock_notice' => 'En caso de problemas de stock o disponibilidad, nos pondremos en contacto contigo lo antes posible.',

];
