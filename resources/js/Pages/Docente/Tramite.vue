<template>
    <Toast />
    <app-layout :title="title" :mode="2">
        <div class="card shadow-6">
            <div class="grid hidden sm:flex">
                <div class="col-12">
                    <h5 class="font-bold">Trámite documentario</h5>
                </div>
            </div>

            <!-- Pendientes del particular según la relación del área -->
            <div v-if="avisos && (avisos.sin_contrato || avisos.sin_informe)" class="aviso aviso-pendiente mb-4">
                <div class="aviso-cabecera">
                    <i class="pi pi-exclamation-circle"></i>
                    <div class="aviso-titulo">Tienes pendientes para el pago de las {{ avisos.periodo }}</div>
                </div>
                <ul class="aviso-lista">
                    <li v-if="avisos.sin_contrato">
                        <strong>No firmaste tu contrato</strong> de locación de servicios del ciclo 2026-II.
                        Sin el contrato firmado no se puede tramitar tu pago.
                    </li>
                    <li v-if="avisos.sin_informe">
                        <strong>No presentaste tu informe</strong> de las {{ avisos.periodo }}.
                        Genéralo abajo, en <em>Informe N° 1</em>; luego imprímelo, fírmalo y entrégalo
                        en la oficina de administración.
                    </li>
                </ul>
                <div class="aviso-plazo">
                    <i class="pi pi-clock mr-2"></i>
                    <!-- La fecha termina en "p. m.": nada de punto detrás, o sale doble. -->
                    <template v-if="!avisos.vencido">
                        Tienes plazo hasta el <strong>{{ avisos.plazo_texto }}</strong> para regularizarlo.
                        Después, será de tu entera responsabilidad.
                    </template>
                    <template v-else>
                        El plazo para regularizarlo venció el <strong>{{ avisos.plazo_texto }}</strong>;
                        ahora es de tu entera responsabilidad.
                    </template>
                </div>
                <div class="aviso-contacto">
                    <div>
                        <i class="pi pi-map-marker mr-2"></i>
                        Acércate a la <strong>oficina de administración</strong>: {{ avisos.oficina }}.
                    </div>
                    <div>
                        <i class="pi pi-clock mr-2"></i>
                        Atención {{ avisos.horario }}
                    </div>
                    <div>
                        <i class="pi pi-whatsapp mr-2"></i>
                        Consultas al WhatsApp
                        <a :href="urlConsultas" target="_blank" rel="noopener" class="sin-corte font-bold">{{ telefonoConsultas }}</a>
                    </div>
                </div>
                <div class="aviso-pie">
                    Según la relación de la oficina al {{ avisos.corte }}. Si ya lo regularizaste, no tomes en cuenta este aviso.
                </div>
            </div>

            <!-- El UNAP no gira recibo: se le confirma lo entregado para que no
                 se quede esperando un aviso de RH que no le corresponde. -->
            <div v-if="avisos && avisos.unap_informe_recibido" class="aviso aviso-recibido mb-4">
                <div class="aviso-cabecera">
                    <i class="pi pi-check-circle"></i>
                    <div>
                        <div class="aviso-titulo">Tu informe de las {{ avisos.periodo }} fue recibido</div>
                        <div class="text-sm">Como docente UNAP no emites recibo por honorarios.</div>
                    </div>
                </div>
            </div>

            <div class="grid" v-if="error">
                <div class="col-12">
                    <Tag class="bg-red-500">{{ error }}</Tag>
                </div>
            </div>

            <div class="grid" v-else-if="!informes.length">
                <div class="col-12">
                    <Tag class="bg-gray-500">Todavía no hay informes configurados para este ciclo.</Tag>
                </div>
            </div>

            <!-- Orden: el informe actual arriba y abierto, luego el recibo por
                 honorarios del anterior (plegado) y despues los informes anteriores. -->
            <Accordion v-if="paneles.length" :multiple="true" :activeIndex="abiertos" class="informes">
                <AccordionTab v-for="informe in paneles" :key="informe.__rh ? 'rh' : informe.periodo.id">
                    <template #header>
                        <div v-if="informe.__rh" class="flex align-items-center justify-content-between flex-wrap gap-2 w-full">
                            <div>
                                <i class="pi pi-exclamation-triangle rh-icono-tab mr-2"></i>
                                <span>Emisión de Recibo por Honorarios</span>
                                <span class="text-500 ml-2 font-normal">{{ rh.periodo }}</span>
                            </div>
                            <Tag :class="rh.vencido ? 'bg-red-600' : 'bg-orange-500'">
                                {{ rh.vencido ? "Plazo vencido" : "Urgente" }}
                            </Tag>
                        </div>
                        <div v-else class="flex align-items-center justify-content-between flex-wrap gap-2 w-full">
                            <div>
                                <span>{{ informe.periodo.nombre }}</span>
                                <span class="text-500 ml-2 font-normal">{{ informe.periodo.desde }} al {{ informe.periodo.hasta }}</span>
                            </div>
                            <Tag :class="claseInforme(informe)">{{ estadoInforme(informe) }}</Tag>
                        </div>
                    </template>

                        <!-- Recibo por honorarios del informe anterior: plegado entre el informe
                             actual y el anterior, para que no se confunda con el que se esta
                             generando. -->
                        <template v-if="informe.__rh">
                            <div class="rh">
                                <p v-if="rh.nombre" class="rh-saludo">
                                    Estimado(a) <strong>{{ rh.nombre }}</strong>: debes presentar tu Recibo por Honorarios
                                    de las {{ periodoCorto }}.
                                </p>

                                <!-- La advertencia va siempre, no solo vencido el plazo: sirve
                                     para que nadie lo deje para el final. -->
                                <div class="rh-plazo" :class="{ vencido: rh.vencido }">
                                    <div>
                                        <i class="pi pi-clock mr-2"></i>
                                        <template v-if="!rh.vencido">
                                            Envía tu recibo hasta el <strong>{{ rh.plazo_texto }}</strong>,
                                            lo antes posible para agilizar el trámite de tu pago.
                                        </template>
                                        <template v-else>
                                            El plazo venció el <strong>{{ rh.plazo_texto }}</strong>.
                                        </template>
                                    </div>
                                    <div class="rh-advertencia">
                                        <i class="pi pi-exclamation-triangle mr-2"></i>
                                        Un recibo enviado después de esa fecha queda bajo responsabilidad del propio docente.
                                    </div>
                                </div>

                                <div class="grid">
                                    <div class="col-12 md:col-4">
                                        <div class="rh-dato">
                                            <div class="rh-etiqueta">Monto del recibo</div>
                                            <div class="rh-copiable">
                                                <span class="rh-monto">S/ {{ montoTexto }}</span>
                                                <Button
                                                    icon="pi pi-copy"
                                                    class="p-button-text p-button-sm"
                                                    aria-label="Copiar monto"
                                                    @click="copiar(montoTexto, 'Monto')"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 md:col-4">
                                        <div class="rh-dato">
                                            <div class="rh-etiqueta">RUC de la UNAP</div>
                                            <div class="rh-copiable">
                                                <span class="rh-ruc">{{ rh.ruc }}</span>
                                                <Button
                                                    icon="pi pi-copy"
                                                    class="p-button-text p-button-sm"
                                                    aria-label="Copiar RUC"
                                                    @click="copiar(rh.ruc, 'RUC')"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 md:col-4">
                                        <div class="rh-dato">
                                            <div class="rh-etiqueta">Forma y medio de pago</div>
                                            <div class="rh-pago">{{ rh.forma_pago }} · {{ rh.medio_pago }}</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="rh-etiqueta mt-2">Concepto</div>
                                <div class="rh-concepto">{{ rh.concepto }}</div>
                                <div class="flex align-items-center gap-3 flex-wrap mt-2">
                                    <Button label="Copiar concepto" icon="pi pi-copy" @click="copiar(rh.concepto, 'Concepto')" />
                                    <span class="text-sm text-600">Pégalo completo en SUNAT, sin cortarlo ni cambiarlo.</span>
                                </div>

                                <div class="rh-etiqueta mt-4">Cómo emitirlo</div>
                                <ol class="rh-pasos">
                                    <li>Entra a <strong>SUNAT Operaciones en Línea</strong> con tu Clave SOL, <strong>desde una computadora o laptop</strong>.</li>
                                    <li>Emite un <strong>Recibo por Honorarios Electrónico</strong> a la UNAP, con el RUC <strong>{{ rh.ruc }}</strong>.</li>
                                    <li>En la descripción del servicio, pega el <strong>concepto</strong> completo.</li>
                                    <li>Monto: <strong>S/ {{ montoTexto }}</strong>. Forma de pago: <strong>{{ rh.forma_pago }}</strong>. Medio de pago: <strong>{{ rh.medio_pago }}</strong>.</li>
                                    <li>Descarga el <strong>PDF</strong> del recibo y envíalo por WhatsApp con el botón de abajo.</li>
                                </ol>

                                <div class="rh-envio">
                                    <div class="rh-envio-texto">
                                        <div class="font-bold">Envía el PDF al WhatsApp <span class="sin-corte">{{ telefono }}</span></div>
                                        <div class="text-sm">
                                            Se abrirá WhatsApp con un mensaje que ya lleva tu nombre y tu DNI ({{ rh.documento }})
                                            para que te identifiquen. Adjunta el PDF y envíalo.
                                        </div>
                                    </div>
                                    <a class="p-button p-component p-button-success" :href="urlWhatsapp" target="_blank" rel="noopener">
                                        <i class="pi pi-whatsapp mr-2"></i> Enviar por WhatsApp
                                    </a>
                                </div>
                            </div>
                        </template>
                        <!-- Sin expediente: todavía no se ha generado -->
                        <template v-else-if="!informe.expediente">
                            <!-- El backend avisa por qué no se puede generar (p. ej. sin horas en el periodo). -->
                            <p v-if="informe.periodo.aviso" class="text-600 mb-3">
                                {{ informe.periodo.aviso }}
                            </p>
                            <p v-else class="text-600 mb-3">
                                Tu informe de este periodo aún no se ha generado.
                            </p>
                            <Button
                                v-if="informe.periodo.habilitado"
                                label="Generar mi informe"
                                icon="pi pi-file"
                                :loading="generando === informe.periodo.id"
                                @click="generar(informe.periodo.id)"
                            />
                            <Tag v-else-if="!informe.periodo.aviso" class="bg-gray-500">
                                Podrás generarlo cuando administración habilite el periodo.
                            </Tag>
                        </template>

                        <!-- Ya entregado: la lista de documentos ya no le sirve,
                             porque no puede cambiar nada. Queda el comprobante,
                             lo que presentó y por dónde va. -->
                        <template v-else-if="presentado(informe)">
                            <div class="flex align-items-center gap-3 flex-wrap mb-2">
                                <span class="codigo">{{ informe.expediente.codigo }}</span>
                                <Tag :class="claseExpediente(informe.expediente)">
                                    {{ informe.expediente.estado_texto }}
                                </Tag>
                            </div>

                            <p class="recepcion mb-3">
                                <i class="pi pi-check-circle mr-1"></i>
                                Lo entregaste en la oficina el
                                <strong>{{ fecha(informe.expediente.recepcionado_en) }}</strong>.
                            </p>
                            <p v-if="informe.expediente.nota" class="text-sm text-600 mb-3">
                                Nota de administración: {{ informe.expediente.nota }}
                            </p>

                            <div class="flex align-items-center gap-3 flex-wrap mb-4">
                                <div v-if="informe.horas" class="dato">
                                    <div class="text-500 text-sm">Total a pagar</div>
                                    <div class="text-xl font-bold text-green-700">{{ informe.horas.total_con_descuento }} h</div>
                                </div>
                                <a
                                    class="p-button p-component p-button-danger"
                                    :href="urlDocumento(informe.expediente.codigo, 'completo')"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <i class="pi pi-download mr-2"></i> Descargar lo que presentaste
                                </a>
                            </div>

                            <div class="font-bold mb-2">Seguimiento de tu informe</div>
                            <ol class="seguimiento">
                                <li v-for="(paso, i) in informe.seguimiento" :key="i" :class="paso.estado">
                                    <i :class="iconoPaso(paso)"></i>
                                    <div>
                                        <div><strong>{{ paso.oficina }}</strong> — {{ paso.accion }}</div>
                                        <div v-if="paso.fecha" class="text-500 text-sm">
                                            {{ paso.estado === "actual" ? "Desde el" : "El" }} {{ fecha(paso.fecha) }}
                                        </div>
                                    </div>
                                </li>
                            </ol>
                            <p class="text-500 text-sm mt-2 mb-0">
                                Los siguientes pasos aparecerán aquí a medida que tu informe avance por las oficinas.
                            </p>
                        </template>

                        <template v-else>
                            <div class="flex align-items-center gap-3 flex-wrap mb-2">
                                <span class="codigo">{{ informe.expediente.codigo }}</span>
                                <Tag :class="claseExpediente(informe.expediente)">
                                    {{ informe.expediente.estado_texto }}
                                </Tag>
                                <Tag
                                    v-if="enPreparacion(informe)"
                                    :class="informe.listo ? 'bg-green-600' : 'bg-orange-500'"
                                >
                                    {{ informe.listo ? 'Documentos completos' : 'Te falta documentación' }}
                                </Tag>
                            </div>

                            <!-- El comprobante de que lo entregó -->
                            <p v-if="informe.expediente.recepcionado_en" class="recepcion mb-3">
                                <i class="pi pi-check-circle mr-1"></i>
                                Presentaste este informe en la oficina el
                                <strong>{{ fecha(informe.expediente.recepcionado_en) }}</strong>.
                            </p>
                            <p v-if="informe.expediente.nota" class="text-sm text-600 mb-3">
                                Nota de administración: {{ informe.expediente.nota }}
                            </p>

                            <!-- Horas, que es lo primero que el docente mira -->
                            <div class="grid mb-2" v-if="informe.horas">
                                <div class="col-6 md:col-3" v-for="h in resumenHoras(informe.horas)" :key="h.etiqueta">
                                    <div class="dato">
                                        <div class="text-500 text-sm">{{ h.etiqueta }}</div>
                                        <div class="text-xl font-bold" :class="h.clase">{{ h.valor }}</div>
                                    </div>
                                </div>
                            </div>

                            <p v-if="informe.horas && informe.horas.tardanzas > 0" class="text-sm text-600 mb-3">
                                Se registraron {{ informe.horas.tardanzas }} tardanza(s).
                                Cada tres equivalen al descuento de una hora académica:
                                se descontaron {{ informe.horas.descuento }} hora(s).
                                <template v-if="informe.horas.arrastre > 0">
                                    Las {{ informe.horas.arrastre }} tardanza(s) restante(s) no completan una hora
                                    y se arrastran al informe siguiente.
                                </template>
                            </p>

                            <!-- Lista de verificación -->
                            <table class="verificacion">
                                <thead>
                                    <tr>
                                        <th>Documento</th>
                                        <th class="col-estado">Estado</th>
                                        <th class="col-accion"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="doc in informe.documentos" :key="doc.codigo">
                                        <td>
                                            {{ doc.nombre }}
                                            <div class="text-500 text-sm">{{ comoSeObtiene(doc.origen) }}</div>
                                            <div v-if="doc.observacion" class="text-sm text-red-600">
                                                {{ doc.observacion }}
                                            </div>

                                            <!-- Hay documentos que no todos presentan -->
                                            <label v-if="doc.declarable" class="no-corresponde">
                                                <input
                                                    type="checkbox"
                                                    :checked="doc.declarado_no_aplica"
                                                    :disabled="marcando === doc.codigo"
                                                    @change="declarar(informe.expediente.codigo, doc.codigo, $event.target.checked)"
                                                />
                                                No me corresponde
                                            </label>
                                            <div v-else-if="doc.bloqueo" class="text-500 text-sm">
                                                <i class="pi pi-lock mr-1"></i>{{ doc.bloqueo }}
                                            </div>
                                        </td>
                                        <td class="col-estado">
                                            <Tag :class="claseEstado(doc)">{{ textoEstado(doc) }}</Tag>
                                        </td>
                                        <td class="col-accion">
                                            <a
                                                v-if="doc.descargable"
                                                class="p-button p-component p-button-sm p-button-outlined"
                                                :href="urlDocumento(informe.expediente.codigo, doc.codigo)"
                                                target="_blank"
                                                rel="noopener"
                                            >
                                                <i class="pi pi-file-pdf mr-1"></i> Ver
                                            </a>
                                            <Button
                                                v-else-if="doc.subible"
                                                class="p-button-sm p-button-outlined"
                                                :label="doc.tiene_archivo ? 'Cambiar' : 'Subir'"
                                                icon="pi pi-upload"
                                                :loading="subiendo === doc.codigo"
                                                @click="elegirArchivo(informe.expediente.codigo, doc.codigo)"
                                            />
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            <div class="mt-3 flex gap-2 flex-wrap">
                                <a
                                    class="p-button p-component p-button-danger"
                                    :href="urlDocumento(informe.expediente.codigo, 'completo')"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <i class="pi pi-download mr-2"></i> Descargar expediente completo
                                </a>
                                <Button
                                    v-if="informe.periodo.habilitado && enPreparacion(informe)"
                                    label="Recalcular mis horas"
                                    icon="pi pi-refresh"
                                    class="p-button-outlined"
                                    :loading="generando === informe.periodo.id"
                                    @click="generar(informe.periodo.id)"
                                />
                            </div>

                            <div v-if="!informe.listo && enPreparacion(informe)" class="mt-3">
                                <Tag class="bg-orange-500">
                                    Antes de llevarlo a la oficina, debes completar:
                                    {{ informe.le_falta_subir.join(', ') }}
                                </Tag>
                            </div>
                            <p v-else-if="enPreparacion(informe)" class="text-600 text-sm mt-3">
                                Imprime estas hojas, fírmalas y entrégalas en la oficina de
                                administración. Cuando las reciban lo verás aquí.
                            </p>
                        </template>
                </AccordionTab>
            </Accordion>

            <!-- Oculto: lo abre el botón de cada fila. Un solo campo para toda
                 la tabla, porque solo se sube un documento a la vez. -->
            <input
                ref="campoArchivo"
                type="file"
                class="hidden"
                accept=".pdf,.jpg,.jpeg,.png"
                @change="enviarArchivo"
            />
        </div>
    </app-layout>
</template>

<script>
import AppLayout from "@/Layouts/AppLayout";
import { Inertia } from "@inertiajs/inertia";
import { useToast } from "primevue/usetoast";
import { computed, ref, toRefs } from "vue";

export default {
    props: {
        errors: Object,
        data: Object,
        rh: Object,
        avisos: Object,
    },
    setup(props) {
        const title = ref("Trámite");
        const { data, rh, avisos } = toRefs(props);
        const toast = useToast();

        // Recibo por honorarios. El monto va sin ".00": "S/ 2445" se lee y se
        // escribe en SUNAT igual, y no se confunde con 244,500.
        const montoTexto = computed(() => {
            const monto = Number(rh.value?.monto ?? 0);
            return Number.isInteger(monto) ? String(monto) : monto.toFixed(2);
        });

        // "Semanas 1 al 8 del ciclo ..." -> "semanas 1 al 8 del ciclo ...",
        // para usarlo a media frase en el saludo.
        const periodoCorto = computed(() => {
            const p = rh.value?.periodo ?? "";
            return p.charAt(0).toLowerCase() + p.slice(1);
        });

        const telefono = computed(() => (rh.value?.whatsapp ?? "")
            .replace(/^51/, "")
            .replace(/(\d{3})(\d{3})(\d{3})/, "$1 $2 $3"));

        // El mensaje lleva nombre y DNI para que la oficina sepa de quién es
        // el PDF sin abrirlo; el archivo lo adjunta el docente.
        const urlWhatsapp = computed(() => {
            if (!rh.value) return "#";
            const lineas = [
                `Recibo por Honorarios - ${rh.value.periodo}`,
                rh.value.nombre ? `Docente: ${rh.value.nombre}` : null,
                `DNI: ${rh.value.documento}`,
                `Monto: S/ ${montoTexto.value}`,
                "Adjunto el PDF de mi recibo.",
            ].filter(Boolean);
            return `https://wa.me/${rh.value.whatsapp}?text=${encodeURIComponent(lineas.join("\n"))}`;
        });

        // WhatsApp de consultas de los avisos: el mensaje ya dice quién
        // escribe y por qué, como el del recibo.
        const formatoTelefono = (numero) => (numero ?? "")
            .replace(/^51/, "")
            .replace(/(\d{3})(\d{3})(\d{3})/, "$1 $2 $3");

        const telefonoConsultas = computed(() => formatoTelefono(avisos.value?.whatsapp_consultas));

        const urlConsultas = computed(() => {
            const a = avisos.value;
            if (!a?.whatsapp_consultas) return "#";
            const pendientes = [
                a.sin_contrato ? "el contrato" : null,
                a.sin_informe ? `el informe de las ${a.periodo}` : null,
            ].filter(Boolean).join(" y ");
            const lineas = [
                `Consulta: tengo pendiente ${pendientes}`,
                a.nombre ? `Docente: ${a.nombre}` : null,
                `DNI: ${a.documento}`,
            ].filter(Boolean);
            return `https://wa.me/${a.whatsapp_consultas}?text=${encodeURIComponent(lineas.join("\n"))}`;
        });

        const copiar = async (texto, que) => {
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(texto);
                } else {
                    // Navegadores viejos o sin HTTPS: el truco del textarea.
                    const campo = document.createElement("textarea");
                    campo.value = texto;
                    campo.setAttribute("readonly", "");
                    campo.style.position = "fixed";
                    campo.style.opacity = "0";
                    document.body.appendChild(campo);
                    campo.select();
                    document.execCommand("copy");
                    document.body.removeChild(campo);
                }
                toast.add({ severity: "success", summary: `${que} copiado`, detail: "Ya puedes pegarlo en SUNAT.", life: 2500 });
            } catch (e) {
                toast.add({ severity: "warn", summary: "No se pudo copiar", detail: "Selecciona el texto y cópialo a mano.", life: 4000 });
            }
        };

        // Orden de los desplegables, pedido por el área el 22/12/2026 para que
        // no se confunda qué informe toca: primero el informe actual (el último
        // habilitado o ya generado), luego el recibo por honorarios del
        // anterior y al final los informes anteriores, del más reciente al
        // más antiguo.
        const informeActual = computed(() => {
            const lista = informes.value;
            for (let i = lista.length - 1; i >= 0; i--) {
                if (lista[i].periodo.habilitado || lista[i].expediente) return lista[i];
            }
            return lista[lista.length - 1] ?? null;
        });

        const paneles = computed(() => {
            const actual = informeActual.value;
            const anteriores = informes.value.filter((i) => i !== actual).reverse();
            return [
                ...(actual ? [actual] : []),
                ...(rh.value ? [{ __rh: true }] : []),
                ...anteriores,
            ];
        });

        // Abre el informe actual; el recibo va plegado. A quien le falta el
        // informe 1 (aviso de pendientes) se le abre también ese, porque ahí
        // es donde tiene que generarlo.
        const abiertos = computed(() => {
            const abiertos = informeActual.value ? [0] : [];
            if (avisos.value?.sin_informe && informes.value.length) {
                const i = paneles.value.indexOf(informes.value[0]);
                if (i > 0) abiertos.push(i);
            }
            return abiertos;
        });

        // En la cabecera del desplegable: el estado del expediente si ya
        // existe, y si no, el del periodo.
        const estadoInforme = (informe) => {
            if (informe.expediente) return informe.expediente.estado_texto;
            if (informe.periodo.habilitado) return "Habilitado";
            return informe.periodo.sin_horas ? "Sin horas" : "Aún no habilitado";
        };

        const claseInforme = (informe) => {
            if (informe.expediente) return claseExpediente(informe.expediente);
            return informe.periodo.habilitado ? "bg-green-600" : "bg-gray-500";
        };

        // Calculados, no copiados: con un ref la pantalla se quedaba con los
        // datos de la primera carga y no reflejaba ni el recalculo de horas ni
        // las marcas de documentos, aunque el servidor ya los hubiera guardado.
        const informes = computed(() => data.value.informes ?? []);
        const error = computed(() => data.value.error ?? null);
        const generando = ref(null);

        const generar = (periodoId) => {
            generando.value = periodoId;
            Inertia.post(route("docentes.tramite.generar", periodoId), {}, {
                preserveScroll: true,
                onFinish: () => { generando.value = null; },
            });
        };

        const urlDocumento = (codigo, tipo) => route("docentes.tramite.documento", [codigo, tipo]);

        // Mientras está en preparación el docente puede tocarlo; después ya hay
        // un papel firmado en la oficina y el expediente queda como está.
        const enPreparacion = (informe) => informe.expediente?.estado === "preparacion";

        // Entregado y en camino. Un expediente observado no entra: ahí sí tiene
        // que ver la lista para saber qué subsanar.
        const presentado = (informe) => !!informe.expediente
            && !["preparacion", "observado"].includes(informe.expediente.estado)
            && !!informe.expediente.recepcionado_en;

        const iconoPaso = (paso) => ({
            hecho: "pi pi-check-circle",
            actual: "pi pi-circle-fill",
        }[paso.estado] ?? "pi pi-circle");

        const claseExpediente = (expediente) => ({
            preparacion: "bg-gray-500",
            recepcionado: "bg-green-600",
            observado: "bg-red-500",
            presidencia: "bg-blue-500",
            rectorado: "bg-blue-500",
            pendiente_recibo: "bg-orange-500",
            finalizado: "bg-green-700",
        }[expediente.estado] ?? "bg-gray-500");

        const fecha = (valor) => {
            if (!valor) return "";
            // Viene "2026-10-28 09:15:00"; al docente le basta el día.
            const [anio, mes, dia] = valor.slice(0, 10).split("-");
            return `${dia}/${mes}/${anio}`;
        };

        // Subida de anexos: el botón abre el campo oculto y al elegir archivo
        // se envía solo, sin un modal de por medio.
        const campoArchivo = ref(null);
        const subiendo = ref(null);
        const destino = ref(null);

        const elegirArchivo = (codigo, tipo) => {
            destino.value = { codigo, tipo };
            campoArchivo.value.value = null;   // permite reelegir el mismo archivo
            campoArchivo.value.click();
        };

        const marcando = ref(null);

        const declarar = (codigo, tipo, noAplica) => {
            marcando.value = tipo;
            Inertia.post(
                route("docentes.tramite.declarar", [codigo, tipo]),
                { no_aplica: noAplica },
                {
                    preserveScroll: true,
                    onFinish: () => { marcando.value = null; },
                },
            );
        };

        const enviarArchivo = (evento) => {
            const archivo = evento.target.files[0];
            if (!archivo || !destino.value) return;

            const { codigo, tipo } = destino.value;
            subiendo.value = tipo;

            Inertia.post(
                route("docentes.tramite.subir", [codigo, tipo]),
                { archivo },
                {
                    forceFormData: true,
                    preserveScroll: true,
                    onFinish: () => {
                        subiendo.value = null;
                        destino.value = null;
                    },
                },
            );
        };

        // Cómo llega cada documento: así el docente entiende de un vistazo
        // qué tiene que hacer él y qué ya está resuelto.
        const comoSeObtiene = (origen) => ({
            generado: "Lo genera el sistema",
            ficha: "Se toma de tu ficha",
            carga_docente: "Debes subirlo tú",
            carga_admin: "Lo adjunta administración",
            fisico: "Lo entregas en físico",
        }[origen] ?? origen);

        const textoEstado = (doc) => {
            if (doc.estado === "no_aplica") return "No aplica";
            if (doc.origen === "generado") return "Listo";
            if (doc.origen === "fisico") return "En físico";
            // Lo que pone administración, como la copia del contrato, está
            // listo cuando lo da por cumplido: no hay nada que validar del docente.
            if (doc.origen === "carga_admin" && doc.estado === "validado") return "Listo";
            return {
                disponible: "Disponible",
                pendiente: "Pendiente",
                presentado: "Presentado",
                en_revision: "En revisión",
                validado: "Validado",
                observado: "Observado",
            }[doc.estado] ?? doc.estado;
        };

        const claseEstado = (doc) => {
            if (doc.estado === "observado") return "bg-red-500";
            if (doc.estado === "no_aplica") return "bg-gray-400";
            if (doc.origen === "generado" || doc.estado === "disponible" || doc.estado === "validado") return "bg-green-600";
            if (doc.origen === "carga_admin" || doc.origen === "fisico") return "bg-blue-500";
            return "bg-orange-500";
        };

        const resumenHoras = (h) => [
            { etiqueta: "Horas presencial", valor: h.presencial, clase: "" },
            { etiqueta: "Horas virtual", valor: h.virtual, clase: "" },
            { etiqueta: "Descuento", valor: h.descuento, clase: h.descuento > 0 ? "text-red-600" : "" },
            { etiqueta: "Total a pagar", valor: h.total_con_descuento, clase: "text-green-700" },
        ];

        return {
            title, informes, error, generando, campoArchivo, subiendo, marcando,
            generar, urlDocumento, comoSeObtiene, textoEstado, claseEstado, resumenHoras,
            elegirArchivo, enviarArchivo, declarar, enPreparacion, claseExpediente, fecha,
            presentado, iconoPaso,
            montoTexto, periodoCorto, telefono, urlWhatsapp, copiar, abiertos, paneles, estadoInforme, claseInforme,
            telefonoConsultas, urlConsultas,
        };
    },
    components: { AppLayout },
};
</script>

<style scoped>
/* Recibo por honorarios: borde naranja de aviso, y los datos que se copian
   en cajas para que el docente vea de un vistazo qué va en cada campo. */
.rh {
    border: 2px solid var(--orange-400, #fb923c);
    border-radius: 10px;
    padding: 1.25rem;
    background: var(--orange-50, #fff7ed);
}
.rh-cabecera {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
}
.rh-icono {
    font-size: 1.6rem;
    color: var(--orange-500, #f97316);
}
.rh-icono-tab {
    color: var(--orange-500, #f97316);
}
.rh-titulo {
    font-size: 1.15rem;
    font-weight: 700;
}
.rh-plazo {
    background: #fff;
    border-left: 4px solid var(--orange-500, #f97316);
    padding: 0.6rem 0.8rem;
    margin: 0 0 1rem 0;
}
.rh-plazo.vencido {
    border-left-color: var(--red-600, #dc2626);
}
.rh-saludo {
    margin: 0 0 0.75rem 0;
}
.rh-advertencia {
    margin-top: 0.4rem;
    color: var(--red-700, #b91c1c);
    font-weight: 600;
    font-size: 0.92rem;
}
.rh-dato {
    background: #fff;
    border: 1px solid var(--surface-border);
    border-radius: 8px;
    padding: 0.6rem 0.8rem;
    height: 100%;
}
.rh-etiqueta {
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: var(--text-color-secondary);
    margin-bottom: 0.25rem;
}
.rh-copiable {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}
.rh-monto {
    font-size: 1.6rem;
    font-weight: 700;
    color: var(--green-700, #15803d);
}
.rh-ruc {
    font-size: 1.25rem;
    font-weight: 700;
    font-family: monospace;
}
.rh-pago {
    font-weight: 600;
    padding-top: 0.35rem;
}
/* Un clic selecciona el concepto entero, por si el botón de copiar falla. */
.rh-concepto {
    background: #fff;
    border: 1px dashed var(--orange-400, #fb923c);
    border-radius: 8px;
    padding: 0.8rem 1rem;
    font-family: monospace;
    font-size: 0.9rem;
    line-height: 1.5;
    user-select: all;
}
.rh-pasos {
    margin: 0.25rem 0 1rem 0;
    padding-left: 1.25rem;
    line-height: 1.7;
}
/* Avisos de la relacion de pendientes: rojo lo que falta, verde lo recibido. */
.aviso {
    border-radius: 10px;
    padding: 1rem 1.25rem;
}
.aviso-cabecera {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
}
.aviso-cabecera > i {
    font-size: 1.5rem;
    margin-top: 0.1rem;
}
.aviso-titulo {
    font-size: 1.05rem;
    font-weight: 700;
}
.aviso-pendiente {
    border: 2px solid var(--red-400, #f87171);
    background: var(--red-50, #fef2f2);
}
.aviso-pendiente .aviso-cabecera > i {
    color: var(--red-600, #dc2626);
}
.aviso-lista {
    margin: 0.6rem 0 0.6rem 0;
    padding-left: 1.25rem;
    line-height: 1.6;
}
.aviso-lista li + li {
    margin-top: 0.35rem;
}
.aviso-plazo {
    background: #fff;
    border-left: 4px solid var(--red-500, #ef4444);
    padding: 0.5rem 0.75rem;
    margin-bottom: 0.6rem;
    color: var(--red-800, #991b1b);
}
.aviso-contacto {
    background: #fff;
    border: 1px solid var(--red-200, #fecaca);
    border-radius: 8px;
    padding: 0.6rem 0.8rem;
    margin-bottom: 0.6rem;
    line-height: 1.8;
}
.aviso-contacto a {
    color: var(--green-700, #15803d);
}
.aviso-pie {
    font-size: 0.85rem;
    color: var(--text-color-secondary);
}
.aviso-recibido {
    border: 2px solid var(--green-400, #4ade80);
    background: var(--green-50, #f0fdf4);
}
.aviso-recibido .aviso-cabecera > i {
    color: var(--green-600, #16a34a);
}
/* Un numero de telefono partido en dos lineas no se puede leer de corrido. */
.sin-corte {
    white-space: nowrap;
}
.rh-envio {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
    background: #fff;
    border: 1px solid var(--green-300, #86efac);
    border-radius: 8px;
    padding: 0.8rem 1rem;
}
/* Base de 16rem y no 0: con flex-1 el texto se encogia hasta una columna
   estrecha al lado del boton en vez de dejar que el boton bajara de linea. */
.rh-envio-texto {
    flex: 1 1 16rem;
    min-width: 0;
}
@media (max-width: 576px) {
    .rh-envio {
        flex-direction: column;
        align-items: stretch;
    }
    /* En columna la base de 16rem se aplicaria a la altura y dejaria un
       hueco entre el texto y el boton. */
    .rh-envio-texto {
        flex: none;
    }
    .rh-envio .p-button {
        justify-content: center;
    }
}
.codigo {
    font-family: monospace;
    font-size: 1.05rem;
    font-weight: 700;
    /* El gap de la fila no siempre llega, y el codigo quedaba pegado a la
       etiqueta de estado: "EXP-2026II-1-0110Documentos completos". */
    margin-right: 0.75rem;
}
.dato {
    border: 1px solid var(--surface-border);
    border-radius: 6px;
    padding: 0.6rem 0.8rem;
}
.verificacion {
    width: 100%;
    border-collapse: collapse;
}
.verificacion th,
.verificacion td {
    border-bottom: 1px solid var(--surface-border);
    padding: 0.55rem 0.4rem;
    text-align: left;
    vertical-align: top;
}
.verificacion th {
    font-size: 0.85rem;
    color: var(--text-color-secondary);
}
.col-estado {
    width: 9.5rem;
}
.col-accion {
    width: 6rem;
    text-align: right;
}
.recepcion {
    color: var(--green-700, #15803d);
    font-size: 0.95rem;
    margin: 0;
}
/* Como el seguimiento de un envío: una línea que une los pasos, verde lo
   que ya pasó, azul donde está ahora y gris lo que falta. */
.seguimiento {
    list-style: none;
    margin: 0;
    padding: 0;
}
.seguimiento li {
    position: relative;
    display: flex;
    gap: 0.75rem;
    padding: 0 0 1rem 0;
}
.seguimiento li:last-child {
    padding-bottom: 0;
}
.seguimiento li:not(:last-child)::before {
    content: "";
    position: absolute;
    left: 0.6rem;
    top: 1.4rem;
    bottom: 0.1rem;
    border-left: 2px solid var(--surface-border);
}
.seguimiento li > i {
    font-size: 1.25rem;
    line-height: 1.4rem;
    color: var(--gray-400, #9ca3af);
}
.seguimiento li.hecho > i {
    color: var(--green-600, #16a34a);
}
.seguimiento li.actual > i {
    color: var(--blue-500, #3b82f6);
}
.seguimiento li.pendiente {
    color: var(--text-color-secondary);
}
.no-corresponde {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    margin-top: 0.35rem;
    font-size: 0.85rem;
    color: var(--text-color-secondary);
    cursor: pointer;
}
</style>
