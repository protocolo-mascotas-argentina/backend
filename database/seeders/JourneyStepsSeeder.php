<?php

namespace Database\Seeders;

use App\Enums\DashboardPersona;
use App\Enums\JourneyPhase;
use App\Models\JourneyStep;
use App\Utils\Enums\Species;
use Illuminate\Database\Seeder;

/**
 * The two arcs a case can walk. Steps are matched by persona, species and title
 * so running the seeder again updates the copy of a case's journey without
 * duplicating steps or disturbing what people already ticked off.
 *
 * Species matters here: a dog covers kilometres in a day and is found by people
 * who saw it walking, while a cat almost always hides within a few houses and is
 * found by whoever looks under the right car.
 *
 * The two arcs are not the same task. A family is searching, and every step
 * widens the net. A transit already has the animal: their steps are about
 * reaching the family that is looking for it, and about keeping the animal safe
 * and healthy in the meantime.
 */
class JourneyStepsSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedArc(DashboardPersona::Family, $this->familySteps());
        $this->seedArc(DashboardPersona::Transit, $this->transitSteps());
    }

    /**
     * @param  array<int, array{
     *     species: Species,
     *     phase: JourneyPhase,
     *     day_offset: int,
     *     title: string,
     *     body: string,
     *     cta_label?: string,
     *     action_key?: string
     * }>  $steps
     */
    private function seedArc(DashboardPersona $persona, array $steps): void
    {
        foreach ($steps as $position => $step) {
            JourneyStep::updateOrCreate(
                [
                    'persona' => $persona->value,
                    'species' => $step['species']->value,
                    'title' => $step['title'],
                ],
                [
                    'phase' => $step['phase'],
                    'day_offset' => $step['day_offset'],
                    'position' => $position,
                    'body' => $step['body'],
                    'cta_label' => $step['cta_label'] ?? null,
                    'action_key' => $step['action_key'] ?? null,
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * @return array<int, array{
     *     species: Species,
     *     phase: JourneyPhase,
     *     day_offset: int,
     *     title: string,
     *     body: string,
     *     cta_label?: string,
     *     action_key?: string
     * }>
     */
    /**
     * The Transit (found pet) arc: reaching the family that is looking for this
     * animal, and keeping it safe while that happens.
     *
     * @return array<int, array{
     *     species: Species,
     *     phase: JourneyPhase,
     *     day_offset: int,
     *     title: string,
     *     body: string,
     *     cta_label?: string,
     *     action_key?: string
     * }>
     */
    private function transitSteps(): array
    {
        return [
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 0,
                'title' => 'Revisá si tiene identificación y conservá su aspecto tal como apareció',
                'body' => 'Antes de asumir que no tiene familia, revisá con calma si lleva chapita, collar, arnés, medalla o alguna otra identificación visible. Mirá también por dentro del collar: muchas veces el teléfono está gastado, escrito a mano o apenas legible. Sacale fotos apenas lo encontrás y tratá de no cambiarle el aspecto antes de publicarlo: no le saques el collar, no lo bañes, no le cortes el pelo ni le pongas ropa que pueda confundir. Si no encontrás un dato directo, anotá y fotografiá cualquier rasgo particular, como manchas, cicatrices, una prenda o una marca poco común. También prestá atención a sus hábitos y a cómo se comporta: si parece doméstico, si busca entrar a una casa, si sabe pasear con correa, si está desorientado o si evita a las personas. Una veterinaria puede ayudarte a leer mejor esas señales y a revisar datos importantes, como si está esterilizada o hace cuánto parece estar en la calle. Todo eso puede dar una idea de cuánto tiempo lleva perdida, cuánto pudo haberse alejado de su hogar y de si es probable que alguien la esté buscando. Tampoco te apures a difundirla en adopción: muchas familias tardan en aparecer, sobre todo personas mayores o quienes están pasando por una situación difícil, y un plazo prudente puede hacer la diferencia entre una adopción apurada y un reencuentro.',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 0,
                'title' => 'Llevala cuanto antes a ver si tiene chip',
                'body' => 'Llevala a una veterinaria para ver si tiene chip lo antes posible. Es algo rápido, simple y en muchos lugares se hace sin costo. Lo más probable es que no tenga, pero igual vale la pena sacarse la duda, especialmente si es o parece un animal de raza. Si aparece un chip y los datos siguen vigentes, puede abrir la puerta al reencuentro más rápido de todo el proceso. Y si no aparece nada, la visita igual sigue siendo útil: también puede ayudarte a confirmar datos sobre su estado general, si está esterilizada y qué tan probable es que alguien la esté buscando según sus hábitos, su condición y su comportamiento. Te pedimos que esos datos los cargues o los actualices en la ficha, porque son muy valiosos para los voluntarios de Misión Mascota cuando ayudan a revisar el caso y priorizar posibles coincidencias.',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 0,
                'title' => 'Cargá bien el lugar y la hora del hallazgo',
                'body' => 'La ubicación exacta y el momento en que apareció pueden ser el dato que le permita a una familia reconocer que se trata de su mascota. No lo tomes como un detalle menor: esa información ayuda a reconstruir recorridos, a estimar desde dónde pudo venir y a comparar mejor el caso con mascotas perdidas de la zona. Revisá que la ficha tenga bien marcada la zona, la calle o la referencia más precisa posible, y sumá también la hora o el rango horario si lo sabés. Si antes de retenerla la vieron en otros lugares o en distintos momentos, indicá también eso en la publicación: cada punto ayuda a reconstruir su posible recorrido. Un error ahí puede hacer perder tiempo valioso o dejar pasar una coincidencia importante.',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 0,
                'title' => 'Elegí bien la foto principal y sumá más imágenes',
                'body' => 'La foto principal tiene que ayudar a que una familia reconozca a su mascota en un segundo. Elegí una imagen clara, de cuerpo entero, con buena luz y sin texto encima: no uses un cartel editado ni una captura con letras, flechas o marcos, porque eso tapa detalles importantes. Si podés, sacale las fotos antes de cambiarle demasiado el aspecto o de ponerle cosas que no tenía cuando apareció. También te recomendamos subir varias imágenes más donde se vean rasgos particulares, como manchas, cicatrices, la cara, el pecho, las patas, la cola o un costado del cuerpo. Esas fotos extra ayudan a confirmar o descartar coincidencias más rápido, sin perder tiempo en mensajes de ida y vuelta cuando cada minuto cuenta.',
                'cta_label' => 'Revisar la foto',
                'action_key' => 'improve_photo',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 0,
                'title' => 'Compartí el caso completo en la zona donde apareció',
                'body' => 'Mandá el aviso a tus contactos, a los grupos del barrio y a las redes o comunidades de la zona donde apareció. Siempre que puedas, compartí el link del caso o el cartel con el MMN, y no solo una foto suelta, porque ahí está toda la información importante y actualizada. Al mismo tiempo, reservate uno o dos datos clave para verificar a quien aparezca diciendo que es la familia, como una seña poco visible, una marca puntual o algún detalle que prefieras no publicar completo, especialmente si es o parece un animal de raza. Muchas familias buscan muy cerca del lugar donde su mascota fue vista por última vez, y muchísimos reencuentros ocurren cuando alguien cruza la publicación de quien la perdió con la de quien la retuvo. Cuanto más fácil sea llegar al caso completo, más rápido puede darse ese cruce. Si te genera dudas qué conviene mostrar y qué conviene reservar, podés pedir orientación al equipo de Misión Mascota.',
                'cta_label' => 'Compartir por WhatsApp',
                'action_key' => 'share_whatsapp',
            ],
            [
                'species' => Species::CAT,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 0,
                'title' => 'Antes de retenerlo, confirmá que realmente esté perdido',
                'body' => 'Muchos gatos que parecen abandonados en realidad tienen casa, salen solos y repiten la misma rutina todos los días. Antes de moverlo de la zona, observá si vuelve siempre al mismo lugar, si está bien alimentado, si espera en una puerta, si alguien lo saluda por su nombre o si entra y sale con naturalidad por una cuadra determinada. También podés preguntar en las casas o comercios cercanos si lo conocen. En estos casos, apurarse a retirarlo del lugar puede terminar perdiéndolo de verdad, porque lo aleja del punto donde su familia sabe buscarlo.',
            ],
            [
                'species' => Species::DOG,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 1,
                'title' => 'Preguntá en la cuadra y en los puntos clave del hallazgo',
                'body' => 'Empezá por los comercios, encargados de edificio, cuidacoches y personas que pasan muchas horas en la zona donde apareció. Son quienes más chances tienen de haberlo visto antes, de saber si ya venía circulando por ahí o de reconocer si vive cerca. Mostrales el aviso o el cartel con el MMN y preguntá si lo habían visto antes, si alguien preguntó por él o si saben de una familia que lo esté buscando. En muchos casos, un perro que se escapó no está tan lejos de su casa, y el dato más útil aparece justo en esa primera cuadra.',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 1,
                'title' => 'Generá y guardá el cartel para difundir sin errores',
                'body' => 'El cartel se arma automáticamente con los datos que ya cargaste en el caso, para que no tengas que volver a escribir todo a las apuradas ni arriesgarte a dejar afuera información importante. Incluye la foto, la zona del hallazgo y el MMN, que es el número de caso de Misión Mascota donde siempre queda la información actualizada. Tenerlo listo desde el inicio te ahorra tiempo para compartirlo por WhatsApp, en grupos, en redes o impreso en la zona donde apareció. Cuando armes la difusión, procurá reservar uno o dos datos clave para verificar a quien reclame la mascota, como una seña particular o un detalle que no haga falta publicar completo. En búsquedas y reencuentros, muchas veces la diferencia la hace que el dato correcto llegue rápido y claro. Si no sabés bien qué mostrar y qué guardar, podés pedir orientación al equipo de Misión Mascota.',
                'cta_label' => 'Generar el cartel',
                'action_key' => 'poster',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Neighborhood,
                'day_offset' => 3,
                'title' => 'Pegá carteles en la zona del hallazgo, no en cualquier lado',
                'body' => 'Los carteles tienen que estar donde apareció, no donde vivís vos ni donde te quede más cómodo. Cubrí bien las esquinas, la plaza, las paradas, los comercios, las veterinarias y los puntos de paso de esas pocas cuadras, porque es ahí donde la familia suele buscar, preguntar y pegar los suyos. Asegurate de que el cartel tenga el MMN bien visible, así cualquiera que lo vea puede llegar rápido al caso actualizado. Si reservaste uno o dos datos clave para verificar a quien la reclame, cuidá que tampoco queden expuestos en el cartel. En muchos reencuentros, el cruce ocurre justamente cuando la publicación de la familia y la del tránsito se encuentran en la misma zona.',
                'cta_label' => 'Ver el cartel',
                'action_key' => 'poster',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Neighborhood,
                'day_offset' => 4,
                'title' => 'Publicá en los grupos de esa zona y llevá el seguimiento',
                'body' => 'Preparamos una lista de grupos comunitarios del área donde apareció para que sepas por dónde empezar. Publicá el caso en cada uno, marcá dónde ya estuviste y tratá de compartir siempre el enlace o el cartel con el MMN para que la información siga actualizada. Igual que en el resto de la difusión, reservate uno o dos datos clave para verificar a quien diga ser la familia, sobre todo si es o parece un animal de raza. Ese seguimiento también le da al equipo de Misión Mascota una referencia más clara de cómo se está moviendo el caso y permite orientarte mejor si aparece una duda o un contacto sospechoso.',
                'cta_label' => 'Revisar la foto',
                'action_key' => 'improve_photo',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Neighborhood,
                'day_offset' => 5,
                'title' => 'Dejá el MMN en veterinarias, refugios y pet shops de la zona',
                'body' => 'Pasá por las veterinarias, refugios, proteccionistas y pet shops cercanos, y dejales el MMN bien claro para que puedan ubicar rápido el caso en Misión Mascota. Cuando una familia empieza a buscar, esos lugares suelen ser de los primeros donde pregunta, igual que cuando alguien encuentra una mascota y no sabe qué hacer. Por eso funcionan como puntos de cruce muy valiosos entre quien la está buscando y quien la retuvo. Si podés, dejales también el cartel o el enlace al caso para que tengan siempre la información actualizada a mano.',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Neighborhood,
                'day_offset' => 6,
                'title' => 'Revisá quién podría estar buscándola',
                'body' => 'Nuestro motor de comparaciones te acerca primero las publicaciones de mascotas perdidas que más podrían parecerse a tu caso según la zona, la fecha y las características cargadas. No es perfecto y a veces puede mostrar falsos positivos, pero sirve muchísimo para bajar el ruido y ayudarte a mirar antes lo más relevante. Revisá esas coincidencias con paciencia y volvé a mirarlas con frecuencia: una foto vieja, el barro, el miedo, un cambio de peso o el estado en que apareció pueden hacer que una mascota se vea distinta. También podés votar positivo o negativo cada comparación para ayudarnos a revisar mejor cuáles conviene mirar con más atención y cuáles se pueden descartar antes. En Misión Mascota hacemos este trabajo todos los días, pero cuando quien la retuvo también lo revisa, muchas veces el reencuentro se acelera mucho.',
                'cta_label' => 'Ver coincidencias',
                'action_key' => 'check_matches',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Widen,
                'day_offset' => 8,
                'title' => 'Hacele un control veterinario y protegé a todos',
                'body' => 'Una revisión general, el control de parásitos y una evaluación básica de su estado de salud ayudan a cuidar tanto a la mascota como a los animales que ya viven con vos. Si está herida, muy flaca, deshidratada o se la ve decaída, esto no puede esperar a que aparezca la familia. Además de atender lo urgente, una veterinaria puede orientarte sobre aislamiento, alimentación, higiene y convivencia mientras sigue el tránsito. Resolver bien esta parte también es una forma de sostener el caso con responsabilidad hasta que aparezca quien la está buscando.',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Widen,
                'day_offset' => 10,
                'title' => 'Avisá en el municipio, zoonosis y los refugios',
                'body' => 'Registrá el hallazgo en zoonosis, en el municipio, en refugios y con proteccionistas de tu zona. No siempre todo queda publicado enseguida ni con datos completos, así que dejar asentado que la mascota está en tránsito puede evitar que la familia siga buscándola donde no está o que se dupliquen esfuerzos sin necesidad. Dejá también el MMN para que puedan ubicar rápido el caso actualizado en Misión Mascota si alguien consulta por una mascota parecida. Aunque no tengan novedades en ese momento, volver a insistir más adelante también puede ayudar a destrabar el reencuentro.',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Widen,
                'day_offset' => 14,
                'title' => 'Renová el aviso para no dejar caer el caso',
                'body' => 'Renovar el aviso es la forma más simple de mantener activo el caso mientras la mascota sigue en tránsito. Mientras siga vigente, renovarlo es gratis, lleva muy poco tiempo y cada renovación te muestra cuándo volverá a vencer. La gran ventaja es que así seguís visible sin tener que volver a publicar todo desde cero, y además nos confirmás que la mascota sigue con vos y que podemos contactarte rápido si aparece una familia, una coincidencia o un dato importante. Si el aviso se vence, el caso pierde fuerza y después vas a tener que reactivarlo.',
                'cta_label' => 'Renovar el aviso',
                'action_key' => 'renew_post',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Widen,
                'day_offset' => 21,
                'title' => 'Acordá una entrega segura y bien verificada',
                'body' => 'Cuando alguien diga que es su mascota, pedile fotos previas, la libreta sanitaria o que cuente esos datos clave que reservaste sin publicar. Si es o parece un animal de raza, esta verificación es todavía más importante para evitar reclamos oportunistas. Verificar no es desconfiar porque sí: es cuidar bien un caso que llevó tiempo, exposición y responsabilidad. Si avanzan con la entrega, hacelo en un lugar público, de día y, si lo necesitás, con alguien acompañándote. Una entrega apurada al primero que llama puede arruinar un caso que venía bien llevado. Si algo no cierra o no sabés cómo seguir, contactá al equipo de Misión Mascota antes de avanzar.',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Persistence,
                'day_offset' => 35,
                'title' => 'Sumá más fotos si todavía no alcanza para identificarla bien',
                'body' => 'Si la publicación todavía tiene pocas imágenes o no muestra bien sus rasgos, este es un buen momento para agregar más fotos útiles. Sumá tomas donde se vean mejor la cara, el pecho, las patas, la cola, un costado del cuerpo, manchas, cicatrices o cualquier detalle particular que ayude a reconocerla. A medida que pasan los días, contar con más imágenes claras puede destrabar comparaciones y evitar mensajes de ida y vuelta para pedir datos básicos. Y aunque agregues fotos nuevas, seguí reservando uno o dos datos clave para verificar a quien la reclame. Si dudás sobre qué mostrar y qué guardar, podés pedir orientación al equipo de Misión Mascota.',
                'cta_label' => 'Ver mi lista de difusión',
                'action_key' => 'outreach_groups',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Persistence,
                'day_offset' => 45,
                'title' => 'Pensá el paso siguiente con calma y sin cerrar puertas',
                'body' => 'Si pasaron semanas sin novedades, es normal que empieces a preguntarte cómo seguir. Tal vez puedas sostener el tránsito un tiempo más, o tal vez necesites pensar una adopción responsable si la familia no aparece. No hace falta decidirlo de golpe ni en soledad: contanos qué situación estás atravesando y te orientamos. Si por fuerza mayor llegás a dar a la mascota en adopción, informale a la familia adoptante cuál es el origen del caso y preguntale si está de acuerdo en mantener la búsqueda activa por un tiempo prudencial más. Incluso si empezás a evaluar otro camino, mantené el aviso activo, porque hay familias que aparecen mucho después y reencuentros que llegan cuando parecía que ya no iba a pasar.',
            ],
        ];
    }

    private function familySteps(): array
    {
        return [
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 0,
                'title' => 'Tomá recaudos desde el primer momento',
                'body' => 'Hoy una búsqueda ya no pasa solo por salir a la calle: también circula por grupos, redes, estados, capturas y mensajes que se reenvían de un teléfono a otro en cuestión de minutos. Esa transformación ayudó muchísimo a encontrar mascotas más rápido, pero también expone tu número, tu WhatsApp y tu urgencia a personas desconocidas, y algunas intentan aprovecharse de ese momento sensible. Por eso, si ya publicaste un medio de contacto privado, mantenete alerta, agendá nuestro WhatsApp oficial y nuestro correo oficial, y recordá que nunca te vamos a pedir datos de pago, claves ni códigos por WhatsApp o por teléfono. También tené presente que cualquier tránsito que quiera devolver una mascota de verdad va a buscar la manera más simple, clara y directa de hacerlo, sin vueltas raras ni procedimientos sospechosos. Ante cualquier duda, escribinos por WhatsApp: llevamos una base de datos de metodologías de robo o estafa y de números ya denunciados, y eso muchas veces permite reconocer una maniobra y frenarla antes de que avance.',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 0,
                'title' => 'Elegí bien la foto principal y sumá más imágenes',
                'body' => 'La foto principal puede hacer que alguien reconozca a tu mascota a tiempo. Elegí una imagen clara, de cuerpo entero, con buena luz y sin texto encima: no uses un cartel editado, una captura con letras, flechas o marcos, porque eso tapa detalles importantes. También te recomendamos subir varias fotos más donde se vean rasgos particulares, como manchas, cicatrices, la cara, el pecho, las patas, la cola o un costado del cuerpo. Esas imágenes ayudan a confirmar rápido si se trata o no de una coincidencia, sin perder tiempo en mensajes de ida y vuelta justo cuando cada minuto importa.',
                'cta_label' => 'Revisar la foto',
                'action_key' => 'improve_photo',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 0,
                'title' => 'Generá y guardá el cartel para difundir sin errores',
                'body' => 'El cartel se arma automáticamente con los datos que ya cargaste en tu aviso, para que no tengas que volver a escribir nada a las apuradas ni correr el riesgo de equivocarte justo en un momento crítico. Incluye la foto, tu contacto, la zona y el MMN, que es el número de caso de Misión Mascota donde siempre está la información importante actualizada. Tenerlo listo desde el inicio te ahorra tiempo para compartir, y además evita un problema muy común: publicaciones que parecen prometedoras pero no tienen datos suficientes o tienen errores que frenan la búsqueda.',
                'cta_label' => 'Generar el cartel',
                'action_key' => 'poster',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 0,
                'title' => 'Compartí el aviso completo con tus contactos cercanos',
                'body' => 'Mandá el aviso a tu familia, a tus vecinos y a los grupos de WhatsApp del barrio, la cuadra o el edificio. Siempre que puedas, compartí el link del caso y no solo una foto suelta, porque ahí está toda la información importante y se mantiene actualizada. La gente que pasa todos los días por tu zona puede reconocerla, avisarte si la vio recién o reenviar el caso a la persona justa sin perder tiempo.',
                'cta_label' => 'Compartir por WhatsApp',
                'action_key' => 'share_whatsapp',
            ],
            [
                'species' => Species::DOG,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 0,
                'title' => 'Salí a recorrer la zona y ampliá la búsqueda rápido',
                'body' => 'Salí a buscarlo por la zona cuanto antes, llamándolo por su nombre y llevando su correa, su juguete o comida que reconozca. Si lo ves asustado, no corras detrás ni lo persigas: muchos perros siguen de largo cuando entran en pánico. Recorré primero tu barrio y después ampliá el radio hacia avenidas, plazas, estaciones de servicio, obras y comercios donde alguien pudo haberlo visto o retenido. En las primeras horas, un perro puede alejarse varias cuadras muy rápido. Después de las 48 horas, además, muchas veces empieza a desplazarse buscando agua, comida o un lugar donde resguardarse, así que conviene mirar también alrededor de recipientes con agua, basureros, comederos callejeros y zonas con sombra o reparo.',
            ],
            [
                'species' => Species::CAT,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 0,
                'title' => 'Buscalo escondido muy cerca de casa',
                'body' => 'Un gato asustado casi nunca se va lejos al principio: lo más común es que se esconda cerca y no responda aunque escuche tu voz. Revisá con linterna debajo de autos, en garajes, techos, patios, terrazas, entre cajas, detrás de macetas, en huecos, sótanos y cualquier lugar donde pueda meterse y quedar inmóvil. Si tenés un frontal, mejor: la luz a la altura de tus ojos hace más fácil detectar el reflejo de los suyos incluso a cierta distancia, sobre todo de noche o en espacios poco iluminados. Empezá por tu casa y seguí por las linderas, una por una. Insistí de noche o de madrugada, cuando hay menos ruido, y probá llamarlo con su comida, el sonido de su plato o cualquier rutina que reconozca.',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 1,
                'title' => 'Avisá en los comercios y puntos clave de tu cuadra',
                'body' => 'Acercate al kiosco, la verdulería, la panadería, la parada del colectivo, los encargados de edificio y a quien cuida autos o trabaja muchas horas en la calle. Son personas que ven el movimiento del barrio todo el día y suelen enterarse rápido si alguien vio a tu mascota, la hizo entrar, la subió a un auto o la llevó a una veterinaria. Mostrales el aviso o el cartel y dejales una forma fácil de contactarte si aparece cualquier dato.',
            ],
            [
                'species' => Species::CAT,
                'phase' => JourneyPhase::Blitz,
                'day_offset' => 1,
                'title' => 'Dejale referencias de olor cerca de casa',
                'body' => 'Dejá cerca de la entrada objetos con olor familiar, como su manta, su cama o una prenda tuya que use seguido. Esas referencias pueden ayudar a orientarlo si está escondido cerca y desubicado. Si vivís en casa, ponelos en un lugar resguardado y tranquilo; si vivís en departamento, usá balcón, pasillo o la puerta de entrada según lo que sea seguro. Sumá agua y, si lo venís buscando de noche, revisá seguido alrededor porque muchos gatos se acercan en silencio y sin dejarse ver enseguida.',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Neighborhood,
                'day_offset' => 3,
                'title' => 'Imprimí y pegá carteles donde la gente los vea de verdad',
                'body' => 'No hace falta empapelar todo el barrio: lo importante es cubrir bien los puntos donde circula gente todos los días. Pegá carteles en esquinas principales, paradas, plazas, veterinarias, pet shops, supermercados y accesos al barrio. Asegurate de que el cartel incluya el MMN, el número de caso de Misión Mascota, porque es la referencia directa a la información actualizada del caso. Comentáselo también a veterinarias y pet shops: muchas personas que encuentran una mascota todavía no saben que también pueden publicarla en la plataforma, y si lo hacen, el motor de comparaciones puede detectar una coincidencia en pocos minutos. Ponelos a la altura de los ojos y protegidos de la lluvia para que sigan legibles varios días. Un cartel bien ubicado puede hacer que alguien que la vio hace un rato se dé cuenta a tiempo de que la están buscando.',
                'cta_label' => 'Ver el cartel',
                'action_key' => 'poster',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Neighborhood,
                'day_offset' => 4,
                'title' => 'Publicá el caso en los grupos de tu zona y llevalos marcados',
                'body' => 'Cuando publicás el caso en la plataforma, armamos un plan de difusión con grupos de Facebook recomendados para que sepas por dónde empezar. La idea es que publiques en cada grupo y los vayas marcando dentro del seguimiento, así no repetís, no te salteás ninguno y también nos dejás al tanto de por dónde ya se movió el caso. Eso le da al equipo de voluntarios de Misión Mascota y a otros usuarios una referencia mucho más clara de cómo se está difundiendo, y permite ponerse en contacto con vos de forma más ágil si hace falta reforzar una zona, sugerir otros grupos o actuar rápido ante un dato importante.',
                'cta_label' => 'Ver mi lista de difusión',
                'action_key' => 'outreach_groups',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Neighborhood,
                'day_offset' => 5,
                'title' => 'Dejá el cartel y el MMN en veterinarias y pet shops',
                'body' => 'Recorré las veterinarias, peluquerías caninas y pet shops cercanos, y dejales el cartel con el MMN bien visible. Muchas personas que encuentran una mascota pasan primero por ahí para pedir ayuda, revisar si tiene chip, comprar alimento o preguntar qué hacer. Si el local tiene tu caso identificado por el número de Misión Mascota, puede ubicar rápido la información actualizada y avisarte sin depender de un papel incompleto o de un dato anotado a mano. Son puntos clave para conectar a tiempo a quien encontró con quien está buscando.',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Neighborhood,
                'day_offset' => 6,
                'title' => 'Revisá las coincidencias sugeridas con atención',
                'body' => 'Nuestro motor de comparaciones te acerca primero las publicaciones que más podrían parecerse a tu caso según la zona, la fecha y las características cargadas. No es perfecto y a veces puede mostrar falsos positivos, pero aun así sirve muchísimo para bajar el ruido y ayudarte a enfocarte antes en lo más relevante. Revisá esas coincidencias con paciencia y volvé a mirarlas con frecuencia: una foto mala, el barro, el miedo, un cambio de peso o un corte de pelo pueden hacer que tu mascota se vea distinta. También podés votar positivo o negativo cada comparación para ayudarnos a revisar mejor cuáles conviene mirar con más atención y cuáles se pueden descartar antes. En Misión Mascota hacemos este trabajo todos los días con todas las publicaciones, pero lo ideal es que cada familia también lo haga por su cuenta, porque eso puede ahorrar tiempo valioso y acelerar un reencuentro.',
                'cta_label' => 'Ver coincidencias',
                'action_key' => 'check_matches',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Widen,
                'day_offset' => 8,
                'title' => 'Consultá en el municipio, zoonosis y los refugios',
                'body' => 'Llamá o acercate a zoonosis, al corralón municipal, a refugios y a proteccionistas de tu zona. No siempre todo queda publicado enseguida ni con datos completos, así que conviene preguntar por ingresos recientes y también por los días anteriores. Dejá el MMN, que es el número de caso de Misión Mascota, para que puedan ubicar rápido la información actualizada si alguien consulta por una mascota parecida. Aunque no tengan novedades en ese momento, volver a insistir más adelante también puede destrabar una búsqueda.',
            ],
            [
                'species' => Species::DOG,
                'phase' => JourneyPhase::Widen,
                'day_offset' => 10,
                'title' => 'Ampliá la búsqueda a barrios vecinos y corredores de paso',
                'body' => 'Si pasaron varios días, no te quedes solo con tu barrio. Un perro perdido puede alejarse mucho, sobre todo si se asustó al principio y después siguió moviéndose para buscar agua, comida o refugio. Ampliá la búsqueda tanto en la calle como en lo digital: repetí la ronda de carteles, recorridas y consultas en barrios vecinos, y reforzá también la difusión en grupos, publicaciones y contactos de esas zonas. Priorizá avenidas, accesos, estaciones de servicio, plazas, zonas de obra y lugares donde pueda haber recipientes con agua o gente que le dé de comer. A esta altura, pensar su recorrido posible suele ser más útil que seguir buscando solo alrededor de casa.',
            ],
            [
                'species' => Species::CAT,
                'phase' => JourneyPhase::Widen,
                'day_offset' => 10,
                'title' => 'Revisá espacios cercanos con ayuda de vecinos que te den confianza',
                'body' => 'No hace falta tocar timbres al azar ni insistir donde no te quieran abrir. Esta búsqueda solo tiene sentido cuando hay una sospecha concreta y cuando un vecino, encargado o alguien de confianza te puede permitir el paso. Ni siquiera la policía puede obligar a otra persona a dejarte entrar solo por sospecha, así que también es importante mirar todo lo posible desde tu casa, terrazas, medianeras, pasillos, veredas y otros espacios públicos, aunque el acceso sea más limitado. Muchas veces la colaboración aparece más fácil cuando el caso ya está bien difundido en la calle, en locales, en redes y en grupos vecinales. En ese contexto, el MMN ayuda mucho: es el número de caso de Misión Mascota y respalda que se trata de una búsqueda real, identificable y llevada responsablemente.',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Widen,
                'day_offset' => 14,
                'title' => 'Renová el aviso para no dejar caer la búsqueda',
                'body' => 'Renovar el aviso es la forma más simple de mantener viva la búsqueda sin tener que empezar de nuevo. Mientras siga vigente, renovarlo es gratis, lleva muy poco tiempo y cada renovación te muestra cuándo volverá a vencer. Si usás Misión Mascota con frecuencia, muchas veces esto se resuelve incluso de forma automática. Lo importante es que la plataforma, el equipo y quienes puedan ayudarte sepan que seguís buscando. Eso nos permite mantener el caso visible, seguir comparándolo y contactarte rápido si aparece un dato, una coincidencia o una oportunidad real de encontrarlo. Si el aviso se vence, la búsqueda pierde fuerza y después vas a tener que reactivarlo.',
                'cta_label' => 'Renovar el aviso',
                'action_key' => 'renew_post',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Widen,
                'day_offset' => 21,
                'title' => 'Volvé a poner carteles para que la búsqueda siga presente',
                'body' => 'Después de unas semanas, muchos carteles ya no se ven: se despegan, se borran, los tapa otro papel o simplemente dejan de llamar la atención. Reponerlos vuelve a poner tu búsqueda frente a ojos nuevos y también frente a personas que recién ahora pueden relacionar lo que vieron con tu caso. En búsquedas largas, volver a estar visible en la calle no es repetir por repetir: es darle otra oportunidad real a un dato que antes no llegó o no se conectó a tiempo.',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Persistence,
                'day_offset' => 35,
                'title' => 'Volvé a publicar con otras fotos y otro enfoque',
                'body' => 'Después de varias semanas, volver a difundir no es repetir lo mismo: es darle al caso una nueva oportunidad de ser visto. En tu publicación de Misión Mascota, lo ideal es que hayas subido varias fotos de tu mascota, porque eso permite mostrar distintos rasgos y ángulos. El equipo de Misión Mascota va a elegir para la portada la imagen que considere más oportuna para ese momento de la búsqueda. Cambiar también el texto ayuda a que la publicación no pase como una repetición más y vuelva a llamar la atención de personas que ya la habían visto sin reconocerlo. A veces, una foto distinta o un detalle nuevo en la imagen es lo que destraba todo.',
                'cta_label' => 'Ver mi lista de difusión',
                'action_key' => 'outreach_groups',
            ],
            [
                'species' => Species::ANY,
                'phase' => JourneyPhase::Persistence,
                'day_offset' => 45,
                'title' => 'No dejes caer la búsqueda',
                'body' => 'Hay reencuentros que llegan después de semanas o de meses, muchas veces porque alguien recién ahora ve el aviso, reconoce un detalle o se anima a hablar. Mientras el caso siga activo, la búsqueda sigue teniendo una oportunidad real: podemos seguir comparándolo con nuevas publicaciones, recibir avistamientos y contactarte rápido si aparece un dato importante. Sabemos que sostener una búsqueda en el tiempo desgasta mucho, pero mantenerla viva también hace posible ese mensaje que todavía no llegó. Y aunque son los menos, también fuimos testigos de reencuentros después de uno o más años: para nosotros, esos son verdaderos milagros, y por eso creemos en todas las búsquedas.',
            ],
        ];
    }
}
