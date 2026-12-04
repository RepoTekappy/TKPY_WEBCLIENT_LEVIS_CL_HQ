/**
 * Modulo Reportes (reemplazo de Reportes VyV).
 *  - tekappyReportes.module.route  : ruta /reportes
 *  - tekappyReportes.controller    : pantalla de reportes y boton del menu lateral
 * La logica y las consultas viven en /reportes/api/reportes.php (PHP + Oracle local de la tienda).
 */
(function (angular) {
    'use strict';

    var API = '/reportes/api/reportes.php';
    var VERSION = '1.1';

    function cabeceras() {
        return { 'Auth-Session': sessionStorage.getItem('PRISMAUTH') || '', 'Accept': 'application/json' };
    }

    function hoy(offsetDias) {
        var d = new Date();
        d.setDate(d.getDate() + (offsetDias || 0));
        return d;
    }

    function aTexto(d) {
        if (!d) { return ''; }
        if (typeof d === 'string') { return d; }
        var m = d.getMonth() + 1, dd = d.getDate();
        return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (dd < 10 ? '0' : '') + dd;
    }

    /** Fecha (Date o 'YYYY-MM-DD') con el patron configurado en config.php (ej: dd/MM/yyyy). */
    function formatearFecha(d, patron) {
        var t = aTexto(d);
        if (!t) { return ''; }
        return (patron || 'dd/MM/yyyy')
            .replace('yyyy', t.substr(0, 4)).replace('yy', t.substr(2, 2))
            .replace('MM', t.substr(5, 2)).replace('dd', t.substr(8, 2));
    }

    /* ------------------------------------------------------------ boton del menu lateral */
    var ReportesMenuCtrl = ['$scope', '$location', 'DocumentPersistedData', 'NotificationService',
        function ($scope, $location, DocumentPersistedData, NotificationService) {
            $scope.goToReportes = function () {
                var info = DocumentPersistedData && DocumentPersistedData.DocumentInformation;
                var docAbierto = info && info.NewFlag !== false && info.Tenders &&
                    (info.Tenders.Taken.length || info.Tenders.Given.length);
                if (docAbierto) {
                    NotificationService.addAlert('3222', '2351'); // hay un documento con pagos en curso
                } else {
                    $location.url('reportes');
                }
            };
        }];

    /* ------------------------------------------------------------ pantalla de reportes */
    var ReportesCtrl = ['$scope', '$http', '$q', '$timeout', 'prismSessionInfo',
        function ($scope, $http, $q, $timeout, prismSessionInfo) {
            var sesion = {};
            try { sesion = prismSessionInfo.get() || {}; } catch (e) { sesion = {}; }

            $scope.cargando = true;
            $scope.ejecutando = false;
            $scope.error = '';
            $scope.reportes = [];
            $scope.grupos = [];
            $scope.filtrosDef = {};
            $scope.sel = null;            // reporte seleccionado
            $scope.valores = {};          // valores de filtros (compartidos entre reportes)
            $scope.opciones = {};         // opciones de combos por filtro
            $scope.cargandoOpc = {};
            $scope.op = { formato: 'pantalla' };
            $scope.resultado = null;
            $scope.ui = { busqueda: '', buscarOpc: {} };
            $scope.instalacion = 'TIENDA';
            $scope.fijos = null;          // modo TIENDA: {SBS:{ID,TEXTO}, TIENDAS:{ID,TEXTO}} fijados por el servidor
            $scope.secciones = [];        // filtros del reporte seleccionado, agrupados para la vista
            $scope.formatoFecha = 'dd/MM/yyyy'; // lo reemplaza config.php (formato_fecha) al cargar el catalogo
            $scope.calendario = { abiertos: {}, opciones: { startingDay: 1, showWeeks: false } };
            $scope.abrirCalendario = function (clave) {
                $scope.calendario.abiertos[clave] = true;
            };

            function mensajeError(resp, porDefecto) {
                var d = resp && resp.data;
                if (d && d.mensaje) { return d.mensaje; }
                if (resp && resp.status === 401) { return 'La sesion de Prism no es valida. Vuelva a ingresar.'; }
                if (resp && resp.status === -1) { return 'No se pudo conectar con el servidor de reportes.'; }
                return porDefecto + (resp && resp.status ? ' (HTTP ' + resp.status + ')' : '');
            }

            /* ---------- catalogo */
            $http.get(API + '?accion=catalogo&v=' + VERSION, { headers: cabeceras() }).then(function (resp) {
                var d = resp.data || {};
                $scope.reportes = d.reportes || [];
                $scope.filtrosDef = d.filtros || {};
                $scope.maxDias = d.max_dias_rango;
                $scope.instalacion = d.instalacion || 'TIENDA';
                $scope.fijos = d.fijos || null;
                $scope.formatoFecha = d.formato_fecha || 'dd/MM/yyyy';
                var porGrupo = {};
                $scope.grupos = [];
                angular.forEach($scope.reportes, function (r) {
                    if (!porGrupo[r.grupo]) {
                        porGrupo[r.grupo] = { titulo: r.grupo, reportes: [] };
                        $scope.grupos.push(porGrupo[r.grupo]);
                    }
                    porGrupo[r.grupo].reportes.push(r);
                });
                iniciarValores();
            }, function (resp) {
                $scope.error = mensajeError(resp, 'No se pudo cargar la lista de reportes');
            }).finally(function () { $scope.cargando = false; });

            function iniciarValores() {
                angular.forEach($scope.filtrosDef, function (f, id) {
                    if (f.tipo === 'rango_fecha') {
                        $scope.valores[id] = { desde: hoy(0), hasta: hoy(0) };
                    } else if (f.tipo === 'multiselect') {
                        $scope.valores[id] = [];
                    } else {
                        $scope.valores[id] = '';
                    }
                    if (f.opciones) { $scope.opciones[id] = f.opciones; }
                });
                if ($scope.filtrosDef.PERIODO1) {
                    $scope.valores.PERIODO1 = { desde: hoy(-7), hasta: hoy(-1) };
                    $scope.valores.PERIODO2 = { desde: hoy(-14), hasta: hoy(-8) };
                }
                if ($scope.fijos) {
                    // Instalacion de TIENDA: Subsidiaria y Tienda vienen fijas desde el servidor.
                    angular.forEach($scope.fijos, function (op, id) {
                        if (!$scope.filtrosDef[id]) { return; }
                        $scope.opciones[id] = [op];
                        $scope.valores[id] = $scope.filtrosDef[id].tipo === 'multiselect' ? [op.ID] : op.ID;
                    });
                    angular.forEach($scope.fijos, function (op, id) { hijosDe(id).forEach(cargarOpciones); });
                    return;
                }
                // Carga los combos sin dependencias (ej: Subsidiaria); los hijos se cargan en cascada.
                angular.forEach($scope.filtrosDef, function (f, id) {
                    if ((f.tipo === 'select' || f.tipo === 'multiselect') && !f.opciones && !f.depende.length) {
                        cargarOpciones(id);
                    }
                });
            }

            $scope.esFijo = function (id) {
                return !!($scope.fijos && $scope.fijos[id]);
            };

            /* ---------- combos */
            function cargarOpciones(id) {
                var f = $scope.filtrosDef[id];
                if ($scope.esFijo(id)) { return; }
                var valoresPadre = {};
                angular.forEach(f.depende, function (p) { valoresPadre[p] = $scope.valores[p]; });
                $scope.cargandoOpc[id] = true;
                return $http.post(API + '?accion=opciones', { filtro: id, valores: valoresPadre }, { headers: cabeceras() })
                    .then(function (resp) {
                        var ops = (resp.data && resp.data.opciones) || [];
                        $scope.opciones[id] = ops;
                        aplicarDefecto(id, ops);
                        hijosDe(id).forEach(cargarOpciones);
                    }, function (resp) {
                        $scope.opciones[id] = [];
                        $scope.error = mensajeError(resp, 'No se pudieron cargar las opciones de ' + f.titulo);
                    }).finally(function () { $scope.cargandoOpc[id] = false; });
            }

            function aplicarDefecto(id, ops) {
                var f = $scope.filtrosDef[id];
                var ids = ops.map(function (o) { return o.ID; });
                if (f.tipo === 'multiselect') {
                    var actuales = ($scope.valores[id] || []).filter(function (v) { return ids.indexOf(v) >= 0; });
                    if (!actuales.length && f.defecto_sesion && sesion[f.defecto_sesion]) {
                        ops.forEach(function (o) { if (o.SID && o.SID === String(sesion[f.defecto_sesion])) { actuales.push(o.ID); } });
                    }
                    $scope.valores[id] = actuales;
                } else {
                    var v = $scope.valores[id];
                    if (ids.indexOf(v) < 0) {
                        v = '';
                        if (f.defecto_sesion && sesion[f.defecto_sesion]) {
                            ops.forEach(function (o) { if (o.SID && o.SID === String(sesion[f.defecto_sesion])) { v = o.ID; } });
                        }
                        if (!v && ops.length === 1) { v = ops[0].ID; }
                    }
                    $scope.valores[id] = v;
                }
            }

            function hijosDe(id) {
                var r = [];
                angular.forEach($scope.filtrosDef, function (f, hijo) {
                    if (!f.opciones && f.depende.indexOf(id) >= 0) { r.push(hijo); }
                });
                return r;
            }

            $scope.cambioFiltro = function (id) {
                hijosDe(id).forEach(cargarOpciones);
            };

            $scope.estaMarcado = function (id, op) {
                return ($scope.valores[id] || []).indexOf(op.ID) >= 0;
            };
            $scope.marcar = function (id, op) {
                var lista = $scope.valores[id] || [];
                var i = lista.indexOf(op.ID);
                if (i >= 0) { lista.splice(i, 1); } else { lista.push(op.ID); }
                $scope.valores[id] = lista;
                $scope.cambioFiltro(id);
            };
            $scope.marcarTodos = function (id, todos) {
                // "Todos" marca solo las opciones visibles con la busqueda actual.
                var visibles = $scope.opcionesVisibles(id).map(function (o) { return o.ID; });
                var lista = ($scope.valores[id] || []).filter(function (v) { return visibles.indexOf(v) < 0; });
                $scope.valores[id] = todos ? lista.concat(visibles) : lista;
                $scope.cambioFiltro(id);
            };

            $scope.opcionesVisibles = function (id) {
                var b = (($scope.ui.buscarOpc[id] || '') + '').toLowerCase();
                var ops = $scope.opciones[id] || [];
                return b ? ops.filter(function (o) { return (o.TEXTO + '').toLowerCase().indexOf(b) >= 0; }) : ops;
            };

            $scope.seleccionados = function (id) {
                var v = $scope.valores[id] || [];
                return ($scope.opciones[id] || []).filter(function (o) { return v.indexOf(o.ID) >= 0; });
            };

            /* ---------- rangos de fecha rapidos */
            $scope.rangoRapido = function (id, tipo) {
                var d = new Date(), desde, hasta;
                d.setHours(0, 0, 0, 0);
                switch (tipo) {
                    case 'hoy': desde = hasta = new Date(d); break;
                    case 'ayer': d.setDate(d.getDate() - 1); desde = hasta = new Date(d); break;
                    case 'semana':
                        hasta = new Date(d);
                        d.setDate(d.getDate() - ((d.getDay() + 6) % 7)); // lunes
                        desde = new Date(d);
                        break;
                    case 'mes': hasta = new Date(d); desde = new Date(d.getFullYear(), d.getMonth(), 1); break;
                    case 'mes_anterior':
                        desde = new Date(d.getFullYear(), d.getMonth() - 1, 1);
                        hasta = new Date(d.getFullYear(), d.getMonth(), 0);
                        break;
                }
                $scope.valores[id] = { desde: desde, hasta: new Date(hasta) };
            };

            /* ---------- seleccion de reporte */
            var SECCIONES = [
                { clave: 'fechas', titulo: 'Periodo' },
                { clave: 'ubicacion', titulo: 'Tienda' },
                { clave: 'otros', titulo: 'Otros filtros' }
            ];

            function seccionDe(id) {
                var f = $scope.filtrosDef[id];
                if (f.tipo === 'rango_fecha') { return 'fechas'; }
                if (id === 'SBS' || id === 'TIENDAS') { return 'ubicacion'; }
                return 'otros';
            }

            $scope.seleccionar = function (r) {
                $scope.sel = r;
                $scope.resultado = null;
                $scope.error = '';
                $scope.op.formato = r.formato === 'excel' ? 'excel' : 'pantalla';
                $scope.secciones = SECCIONES.map(function (s) {
                    return {
                        clave: s.clave,
                        titulo: s.titulo,
                        filtros: r.filtros.filter(function (id) { return seccionDe(id) === s.clave; })
                    };
                }).filter(function (s) { return s.filtros.length; });
            };

            $scope.coincide = function (r) {
                var b = ($scope.ui.busqueda || '').toLowerCase();
                return !b || r.titulo.toLowerCase().indexOf(b) >= 0;
            };

            /* ---------- ejecucion */
            function armarPeticion() {
                var filtros = {}, etiquetas = {};
                angular.forEach($scope.sel.filtros, function (id) {
                    var f = $scope.filtrosDef[id], v = $scope.valores[id];
                    if (f.tipo === 'rango_fecha') {
                        filtros[id] = { desde: aTexto(v && v.desde), hasta: aTexto(v && v.hasta) };
                        etiquetas[id] = formatearFecha(v && v.desde, $scope.formatoFecha) + ' al '
                            + formatearFecha(v && v.hasta, $scope.formatoFecha);
                    } else if (f.tipo === 'multiselect') {
                        filtros[id] = v || [];
                        var ops = $scope.opciones[id] || [];
                        if (filtros[id].length && filtros[id].length === ops.length && ops.length > 1) {
                            etiquetas[id] = 'Todos';
                        } else {
                            etiquetas[id] = ops.filter(function (o) { return filtros[id].indexOf(o.ID) >= 0; })
                                .map(function (o) { return o.TEXTO; }).join(', ');
                        }
                    } else {
                        filtros[id] = v || '';
                        var op = ($scope.opciones[id] || []).filter(function (o) { return o.ID === v; })[0];
                        etiquetas[id] = op ? op.TEXTO : (v || '');
                    }
                });
                return {
                    reporte: $scope.sel.id,
                    formato: $scope.op.formato,
                    filtros: filtros,
                    etiquetas: etiquetas,
                    usuario: sesion.employeename || sesion.username || ''
                };
            }

            function validar() {
                var faltan = [];
                angular.forEach($scope.sel.filtros, function (id) {
                    var f = $scope.filtrosDef[id], v = $scope.valores[id];
                    if (!f.requerido) { return; }
                    if (f.tipo === 'rango_fecha') {
                        if (!v || !v.desde || !v.hasta) { faltan.push(f.titulo); }
                        else if (aTexto(v.desde) > aTexto(v.hasta)) { faltan.push(f.titulo + ' (desde mayor que hasta)'); }
                    } else if (f.tipo === 'multiselect' ? !(v && v.length) : !v) {
                        faltan.push(f.titulo);
                    }
                });
                return faltan;
            }

            $scope.ejecutar = function () {
                if (!$scope.sel || $scope.ejecutando) { return; }
                var faltan = validar();
                if (faltan.length) {
                    $scope.error = 'Complete los filtros: ' + faltan.join(', ') + '.';
                    return;
                }
                $scope.error = '';
                $scope.resultado = null;
                $scope.ejecutando = true;
                var peticion = armarPeticion();
                var esArchivo = peticion.formato !== 'pantalla';

                $http.post(API + '?accion=ejecutar', peticion, {
                    headers: cabeceras(),
                    responseType: esArchivo ? 'arraybuffer' : 'json'
                }).then(function (resp) {
                    if (esArchivo) {
                        descargar(resp);
                    } else {
                        $scope.resultado = resp.data;
                    }
                }, function (resp) {
                    if (esArchivo && resp.data instanceof ArrayBuffer) {
                        try {
                            resp.data = JSON.parse(new TextDecoder('utf-8').decode(new Uint8Array(resp.data)));
                        } catch (e) { resp.data = null; }
                    }
                    $scope.error = mensajeError(resp, 'Error al ejecutar el reporte');
                }).finally(function () { $scope.ejecutando = false; });
            };

            function descargar(resp) {
                var tipo = resp.headers('Content-Type') || 'application/octet-stream';
                var disp = resp.headers('Content-Disposition') || '';
                var m = /filename="?([^";]+)"?/i.exec(disp);
                var nombre = m ? m[1] : ($scope.sel.titulo + ($scope.op.formato === 'pdf' ? '.pdf' : '.xlsx'));
                var blob = new Blob([resp.data], { type: tipo });
                if (window.navigator && window.navigator.msSaveOrOpenBlob) {
                    window.navigator.msSaveOrOpenBlob(blob, nombre);
                    return;
                }
                var url = (window.URL || window.webkitURL).createObjectURL(blob);
                if ($scope.op.formato === 'pdf') {
                    var w = window.open(url, '_blank'); // el PDF se abre en otra pestana para imprimir
                    if (w) {
                        $timeout(function () { (window.URL || window.webkitURL).revokeObjectURL(url); }, 60000);
                        return;
                    }
                }
                var a = document.createElement('a');
                a.href = url;
                a.download = nombre;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                $timeout(function () { (window.URL || window.webkitURL).revokeObjectURL(url); }, 10000);
            }

            $scope.limpiar = function () {
                $scope.resultado = null;
                $scope.error = '';
            };
        }];

    // ui.bootstrap (calendario uib-datepicker-popup) ya viene en el bundle de Prism.
    angular.module('tekappyReportes.controller', ['ui.bootstrap'])
        .controller('ReportesCtrl', ReportesCtrl)
        .controller('ReportesMenuCtrl', ReportesMenuCtrl);

    angular.module('tekappyReportes.module.route', [], null)
        .config(['$stateProvider', function ($stateProvider) {
            $stateProvider.state({
                name: 'reportes',
                url: '/reportes',
                templateUrl: function () { return '/reportes/front/reportes.htm?version=' + VERSION; },
                controller: ReportesCtrl
            });
        }]);
})(window.angular);
