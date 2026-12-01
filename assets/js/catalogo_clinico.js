/**
 * Catálogo de sugerencias clínicas (autocompletado).
 * Formato: [nombre, categoría]. La búsqueda coincide con el nombre O con la categoría,
 * así que escribir "anti" sugiere todos los antibióticos, antigripales, antihistamínicos, etc.
 * El médico siempre puede escribir un valor que no esté en la lista.
 * Para ampliar el catálogo solo agrega líneas aquí (sin tocar PHP).
 */
window.CATALOGO_CLINICO = {

  enfermedades: [
    ['Hipertensión arterial', 'cardiovascular'], ['Hipotensión arterial', 'cardiovascular'],
    ['Insuficiencia cardíaca', 'cardiovascular'], ['Arritmia cardíaca', 'cardiovascular'],
    ['Cardiopatía isquémica', 'cardiovascular'], ['Infarto previo de miocardio', 'cardiovascular'],
    ['Várices', 'cardiovascular'], ['Trombosis venosa', 'cardiovascular'],
    ['Diabetes tipo 1', 'endocrino'], ['Diabetes tipo 2', 'endocrino'], ['Prediabetes', 'endocrino'],
    ['Hipotiroidismo', 'endocrino'], ['Hipertiroidismo', 'endocrino'],
    ['Obesidad', 'endocrino'], ['Dislipidemia', 'endocrino'], ['Colesterol alto', 'endocrino'],
    ['Asma bronquial', 'respiratorio'], ['EPOC', 'respiratorio'], ['Bronquitis crónica', 'respiratorio'],
    ['Rinitis alérgica', 'respiratorio'], ['Sinusitis crónica', 'respiratorio'],
    ['Tuberculosis', 'respiratorio'], ['Apnea del sueño', 'respiratorio'],
    ['Gastritis crónica', 'digestivo'], ['Úlcera gástrica', 'digestivo'],
    ['Reflujo gastroesofágico', 'digestivo'], ['Colon irritable', 'digestivo'],
    ['Hígado graso', 'digestivo'], ['Hepatitis B', 'digestivo'], ['Hepatitis C', 'digestivo'],
    ['Cálculos biliares', 'digestivo'], ['Enfermedad de Chagas', 'infecciosa'],
    ['Insuficiencia renal crónica', 'renal'], ['Cálculos renales', 'renal'],
    ['Infección urinaria recurrente', 'renal'], ['Hiperplasia prostática', 'renal'],
    ['Artritis reumatoide', 'reumatológico'], ['Artrosis', 'reumatológico'],
    ['Osteoporosis', 'reumatológico'], ['Gota', 'reumatológico'], ['Lupus', 'reumatológico'],
    ['Lumbalgia crónica', 'reumatológico'], ['Fibromialgia', 'reumatológico'],
    ['Epilepsia', 'neurológico'], ['Migraña', 'neurológico'], ['Parkinson', 'neurológico'],
    ['Accidente cerebrovascular previo', 'neurológico'], ['Alzheimer', 'neurológico'],
    ['Depresión', 'salud mental'], ['Ansiedad', 'salud mental'], ['Trastorno bipolar', 'salud mental'],
    ['Insomnio', 'salud mental'], ['Anemia', 'hematológico'], ['Anemia ferropénica', 'hematológico'],
    ['Hemofilia', 'hematológico'], ['VIH', 'infecciosa'], ['Cáncer', 'oncológico'],
    ['Glaucoma', 'oftalmológico'], ['Cataratas', 'oftalmológico'], ['Miopía', 'oftalmológico'],
    ['Psoriasis', 'dermatológico'], ['Dermatitis atópica', 'dermatológico'], ['Acné', 'dermatológico'],
    ['Embarazo', 'ginecológico'], ['Endometriosis', 'ginecológico'], ['Síndrome de ovario poliquístico', 'ginecológico'],
    ['Mal de altura crónico', 'otros'], ['Policitemia de altura', 'otros']
  ],

  alergias: [
    ['Penicilina', 'antibiótico'], ['Amoxicilina', 'antibiótico'], ['Cefalosporinas', 'antibiótico'],
    ['Sulfas', 'antibiótico'], ['Macrólidos', 'antibiótico'], ['Quinolonas', 'antibiótico'],
    ['Ibuprofeno', 'antiinflamatorio'], ['Diclofenaco', 'antiinflamatorio'], ['Naproxeno', 'antiinflamatorio'],
    ['Aspirina', 'antiinflamatorio'], ['Antiinflamatorios (AINEs)', 'antiinflamatorio'],
    ['Dipirona (metamizol)', 'analgésico'], ['Paracetamol', 'analgésico'], ['Codeína', 'analgésico'],
    ['Anestesia local (lidocaína)', 'anestésico'], ['Contraste yodado', 'diagnóstico'],
    ['Látex', 'material'], ['Yodo', 'material'], ['Esparadrapo / adhesivos', 'material'], ['Níquel', 'material'],
    ['Polvo / ácaros', 'ambiental'], ['Polen', 'ambiental'], ['Pelo de animales', 'ambiental'],
    ['Moho', 'ambiental'], ['Picaduras de insectos', 'ambiental'],
    ['Maní', 'alimento'], ['Frutos secos', 'alimento'], ['Mariscos', 'alimento'], ['Pescado', 'alimento'],
    ['Huevo', 'alimento'], ['Leche (proteína de la leche)', 'alimento'], ['Gluten', 'alimento'],
    ['Soya', 'alimento'], ['Fresas', 'alimento'], ['Chocolate', 'alimento'],
    ['Sin alergias conocidas', 'ninguna']
  ],

  medicamentos: [
    // Analgésicos / antipiréticos
    ['Paracetamol 500 mg', 'analgésico antipirético'], ['Paracetamol 1 g', 'analgésico antipirético'],
    ['Dipirona 500 mg', 'analgésico antipirético'], ['Tramadol 50 mg', 'analgésico'],
    ['Ketorolaco 10 mg', 'analgésico antiinflamatorio'],
    // Antiinflamatorios
    ['Ibuprofeno 400 mg', 'antiinflamatorio'], ['Ibuprofeno 600 mg', 'antiinflamatorio'],
    ['Diclofenaco 50 mg', 'antiinflamatorio'], ['Naproxeno 550 mg', 'antiinflamatorio'],
    ['Meloxicam 15 mg', 'antiinflamatorio'], ['Prednisona 20 mg', 'antiinflamatorio corticoide'],
    ['Dexametasona 4 mg', 'antiinflamatorio corticoide'], ['Aspirina 100 mg', 'antiagregante antiinflamatorio'],
    // Antibióticos / antibacterianos
    ['Amoxicilina 500 mg', 'antibiótico antibacteriano'], ['Amoxicilina + ácido clavulánico 875/125 mg', 'antibiótico antibacteriano'],
    ['Azitromicina 500 mg', 'antibiótico antibacteriano'], ['Ciprofloxacino 500 mg', 'antibiótico antibacteriano'],
    ['Cefalexina 500 mg', 'antibiótico antibacteriano'], ['Ceftriaxona 1 g', 'antibiótico antibacteriano'],
    ['Claritromicina 500 mg', 'antibiótico antibacteriano'], ['Metronidazol 500 mg', 'antibiótico antiparasitario'],
    ['Trimetoprima-sulfametoxazol', 'antibiótico antibacteriano'], ['Nitrofurantoína 100 mg', 'antibiótico antibacteriano'],
    ['Doxiciclina 100 mg', 'antibiótico antibacteriano'], ['Clindamicina 300 mg', 'antibiótico antibacteriano'],
    // Antigripales / respiratorio
    ['Antigripal (paracetamol + clorfenamina)', 'antigripal'], ['Antigripal con descongestionante', 'antigripal'],
    ['Ambroxol jarabe', 'mucolítico'], ['Bromhexina', 'mucolítico'], ['Dextrometorfano', 'antitusivo'],
    ['Salbutamol inhalador', 'broncodilatador'], ['Budesonida inhalada', 'corticoide inhalado'],
    ['Loratadina 10 mg', 'antihistamínico antialérgico'], ['Cetirizina 10 mg', 'antihistamínico antialérgico'],
    ['Clorfenamina 4 mg', 'antihistamínico antialérgico'], ['Desloratadina 5 mg', 'antihistamínico antialérgico'],
    ['Montelukast 10 mg', 'antiasmático'],
    // Digestivo
    ['Omeprazol 20 mg', 'antiácido protector gástrico'], ['Esomeprazol 40 mg', 'antiácido protector gástrico'],
    ['Ranitidina 150 mg', 'antiácido'], ['Hidróxido de aluminio y magnesio', 'antiácido'],
    ['Metoclopramida 10 mg', 'antiemético'], ['Ondansetrón 8 mg', 'antiemético'],
    ['Loperamida 2 mg', 'antidiarreico'], ['Butilescopolamina 10 mg', 'antiespasmódico'],
    ['Lactulosa', 'laxante'], ['Sales de rehidratación oral', 'hidratación'],
    // Cardiovascular
    ['Enalapril 10 mg', 'antihipertensivo'], ['Losartán 50 mg', 'antihipertensivo'],
    ['Amlodipino 5 mg', 'antihipertensivo'], ['Captopril 25 mg', 'antihipertensivo'],
    ['Atenolol 50 mg', 'antihipertensivo betabloqueante'], ['Carvedilol 6.25 mg', 'antihipertensivo betabloqueante'],
    ['Hidroclorotiazida 25 mg', 'antihipertensivo diurético'], ['Furosemida 40 mg', 'diurético'],
    ['Espironolactona 25 mg', 'diurético'], ['Atorvastatina 20 mg', 'hipolipemiante'],
    ['Simvastatina 20 mg', 'hipolipemiante'], ['Clopidogrel 75 mg', 'antiagregante'],
    ['Warfarina 5 mg', 'anticoagulante'], ['Digoxina 0.25 mg', 'cardiotónico'],
    // Endocrino
    ['Metformina 500 mg', 'antidiabético'], ['Metformina 850 mg', 'antidiabético'],
    ['Glibenclamida 5 mg', 'antidiabético'], ['Insulina NPH', 'antidiabético insulina'],
    ['Insulina rápida', 'antidiabético insulina'], ['Levotiroxina 100 mcg', 'tiroides'],
    // Neuro / salud mental
    ['Carbamazepina 200 mg', 'anticonvulsivante'], ['Fenitoína 100 mg', 'anticonvulsivante'],
    ['Ácido valproico 500 mg', 'anticonvulsivante'], ['Sertralina 50 mg', 'antidepresivo'],
    ['Fluoxetina 20 mg', 'antidepresivo'], ['Amitriptilina 25 mg', 'antidepresivo'],
    ['Diazepam 5 mg', 'ansiolítico'], ['Clonazepam 0.5 mg', 'ansiolítico anticonvulsivante'],
    ['Alprazolam 0.5 mg', 'ansiolítico'], ['Haloperidol 5 mg', 'antipsicótico'],
    // Antiparasitarios / antifúngicos / otros
    ['Albendazol 400 mg', 'antiparasitario'], ['Ivermectina 6 mg', 'antiparasitario'],
    ['Fluconazol 150 mg', 'antifúngico'], ['Aciclovir 400 mg', 'antiviral'],
    ['Alopurinol 100 mg', 'antigotoso'], ['Colchicina 0.5 mg', 'antigotoso'],
    ['Tamsulosina 0.4 mg', 'próstata'], ['Sulfato ferroso 300 mg', 'suplemento hierro'],
    ['Ácido fólico 5 mg', 'suplemento vitamina'], ['Vitamina C', 'suplemento vitamina'],
    ['Vitamina D3', 'suplemento vitamina'], ['Calcio + vitamina D', 'suplemento'],
    ['Anticonceptivos orales', 'hormonal'], ['Ninguno', 'ninguno']
  ]
};
