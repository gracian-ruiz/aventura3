<?php

return [
    'back_link' => 'Back to AventuraBike',
    'title' => 'Aventura Bike Bicycle Rental',
    'subtitle' => 'Aventura Bike Bicycle Rental',
    'form_intro' => 'To continue with the reservation, fill out the form with the start date, end date, model, and size of the bicycle you wish to rent.',
    'important' => 'Important',
    'saturday_hours' => 'We open only until noon on Saturdays',
    'sunday_closed' => 'Closed on Sundays',
    'pickup_option' => 'It is possible to pick up the bicycle the previous day if your rental starts on Sunday.',
    'saturday_time' => 'Saturdays until 1:00 PM',
    'contact_info' => 'If you have any questions, you can <strong><a href="https://wa.me/34950013448" target="_blank" class="text-green-700 underline">send a WhatsApp message</a> or call <a href="tel:950013448" class="text-blue-700 underline">950 013 448</a></strong>.',
    'see_models' => 'Click here to see the models',
    'recogida' => 'MAKE THE RESERVATION AT LEAST 2 HOURS BEFORE PICKING UP THE BIKE',


    // Form fields
    'name' => 'Name',
    'surname' => 'Surname',
    'email' => 'Email',
    'phone' => 'Phone',
    'dni' => 'ID Number',
    'address' => 'Address',
    'dni_images' => 'ID Photos (you can upload several)',
    'dni_images_hint' => 'Front and back.',
    'photos_again' => 'Please choose the photos again: they are not saved until the booking is sent.',
    'notes' => 'Notes',
    'bicycles_to_rent' => 'Bicycles to Rent',

    // Bicycle fields
    'size' => 'Size',
    'select_size' => 'Select size',
    'type' => 'Type',
    'select_type' => 'Select type',
    'quantity' => 'Quantity',
    'select_quantity' => 'Select quantity',
    'start_date' => 'Start date',
    'end_date' => 'End date',
    'add_bike' => 'Add another bicycle',
    'bicycle' => 'Bicycle',
    'remove' => 'Remove',
    'available' => 'Available on those dates.',
    'to_confirm' => 'We need to confirm this one: send the booking and we will contact you.',

    // Terms
    'toggle_terms' => 'View / Hide General Rental Terms',
    'accept_terms' => 'I have read and accept the General Rental Terms.',
    'general_terms_text' => '
    <strong>GENERAL CONDITIONS OF RENTAL SHOP</strong><br><br>
    1. Equipment hire to persons under eighteen (18) years of age is prohibited. The rental agreement for minors under eighteen (18) years of age requires the consent of their legal representatives.<br><br>
    2. It is mandatory to answer all the questions on the form, so that the provision of the services offered and the supply and rental of equipment is subject to compliance with this obligation.<br><br>
    3. The user of the rented equipment is obliged to its custody, preservation, and return, being directly responsible for its deterioration and any damage resulting from its loss or theft, as well as for all those that exceed normal wear and tear due to appropriate and diligent use according to its purpose.<br><br>
    4. The user or, where appropriate, their legal representative is expressly informed and acknowledges that practicing this sport involves an inherent risk of falls or injuries, which may be increased by factors such as age, physical condition, proper use of the equipment, weather conditions, and terrain state. Therefore, Aventura Bike does not assume any liability for injuries that may occur during the practice of this sport and the use of rented equipment.<br><br>
    <strong>Processing of personal data:</strong> Pursuant to the Organic Law 15/1999 of December 13 on the protection of personal data, and the regulations issued for its development, by signing this document you are informed and expressly consent that the personal data provided voluntarily to Aventura Bike S.C., such as name, surname, ID card/residence permit/NIF, date of birth, nationality, gender, postal and/or email address, phone number, contact person, and bank details, as well as any additional data collected for this purpose, will form part of our files as appropriate.
    ',


    // Buttons
    'cancel' => 'Cancel',
    'submit_booking' => 'Submit Booking',
    'sending' => 'Sending…',

    // After sending
    'booking_sent' => 'Booking sent!',
    'booking_sent_text' => 'You will receive a confirmation email soon. If you cannot find it, please check your spam folder.',
    'book_again' => 'Make another booking',
    'booking_error' => 'We could not save your booking. Please try again or call us on +34 950 01 34 48.',
    'booking_repeated' => 'This booking had already been sent, or the page was open for too long. If you received the confirmation email, there is nothing else to do; otherwise, please send it again.',

    // Missing or invalid details
    'dni_incomplete' => 'Please enter the full number of your ID card or passport.',
    'booking_errors' => [
        'required' => 'Please fill in all the fields.',
        'email.email' => 'The email address is not valid.',
        'telefono.min' => 'The phone number is not valid.',
        'max' => 'One of the fields is too long.',
        'acepta_condiciones.accepted' => 'You must accept the general rental terms to continue.',
        'bicicletas.required' => 'Please add at least one bicycle to the booking.',
        'bicicletas.*.talla.required' => 'Please select the size of the bicycle.',
        'bicicletas.*.tipo.required' => 'Please select the type of bicycle.',
        'bicicletas.*.cantidad.required' => 'Please select how many bicycles you need.',
        'bicicletas.*.fecha_inicio.required' => 'Please select the start date.',
        'bicicletas.*.fecha_inicio.after_or_equal' => 'The start date is in the past.',
        'bicicletas.*.fecha_fin.required' => 'Please select the end date.',
        'bicicletas.*.fecha_fin.after_or_equal' => 'The end date cannot be before the start date.',
        'imagenes_dni.required' => 'Please upload at least one photo of your ID.',
        'imagenes_dni.max' => 'You can upload up to :max photos of your ID.',
        'imagenes_dni.*.uploaded' => 'One of the ID photos is too big. Please try a smaller one.',
        'imagenes_dni.*.max' => 'One of the ID photos is too big. Please try a smaller one.',
        'imagenes_dni.*.image' => 'The ID photos must be JPG, PNG or WEBP images.',
        'imagenes_dni.*.mimes' => 'The ID photos must be JPG, PNG or WEBP images.',
    ],
    // Inglés
    'mtb_29' => 'MTB 29” – €25/day',
    'mtb_26' => 'MTB 26” – €15/day',
    'road' => 'Road – €25/day',
    'electric' => 'Electric  – €45/day',
    'electric-doble' => 'Electric Full – €65/day',
    'city' => 'City',
    'model' => 'Model',
    'size' => 'Size',
    'price' => 'Price',
    'availability_note' => 'Bicycles will be provided depending on availability. If the specific model is not available, an equivalent one will be provided.',
    'stock_notice' => 'If there are stock or availability issues, we will contact you as soon as possible.',

];
