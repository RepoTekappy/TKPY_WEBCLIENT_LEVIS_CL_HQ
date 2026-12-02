window.prismApp.config(['$qProvider', function ($qProvider) {
    $qProvider.errorOnUnhandledRejections(false);
}]);
prismApp.controller("transBankPaymentCtrl", ["$scope", "$window", "$q", "DocumentPersistedData", "ExternalDataService", "ModelService", "$state", "$stateParams", "$http", "$log", "LoadingScreen", "$timeout", function ($scope, $window, $q, DocumentPersistedData, ExternalDataService, ModelService, $state, $stateParams, $http, $log, LoadingScreen, $timeout) {
    var deferred = $q.defer();

    $scope.addTBTender = function () {
        $scope.$log = $log;
        scope = ExternalDataService.scope;

        // Declare variables for future use
        var document = [], // To store document information
            tender = [{ // To store Tender information
                amount: DocumentPersistedData.DocumentInformation.Tenders.CurrentAmt, // Tender amount from tender screen
                mode: DocumentPersistedData.DocumentInformation.Tenders.CurrentMode, // Tender Mode (take/give)
                type: DocumentPersistedData.DocumentInformation.Tenders.CurrentType, // Tender type (as integer)
                authcode: DocumentPersistedData.DocumentInformation.Tenders.AuthCode, //Tender Auth code
                forceCreditAuth: DocumentPersistedData.DocumentInformation.Tenders.forceCreditAuth // Tender Auth
            }],
            scope = ExternalDataService.scope;

        if (
            //OnePay (Foreign Currency)
            tender[0].type === 12) {
            $window.doCheckout(tender[0].amount);

        } else {

            var tender_name = scope.tender.tenderType;
            var document_SID = DocumentPersistedData.DocumentInformation.Sid;
            secTimer = 10000;
            $log.log("revisando tipo de pago");
            if (tender[0].type === 11 || tender[0].type === 2) {
                try {
                    var TipoProcesamiento = (tender[0].type === 11) ? angular.element('#tipoProcesamientoDb')[0].value : angular.element('#tipoProcesamientoCr')[0].value;
                    if (TipoProcesamiento === "IntegradoDb" || TipoProcesamiento === "IntegradoCr") {
                        waitingDialog.show('Siga las instrucciones de la ventana identificada como POS transbank');
                        var reqSettings = {
                            url: "/v1/rest/calltransbankintegrado",
                            method: "POST",
                            dataType: "json",
                            contentType: 'application/json',
                            params: {
                                "amount": tender[0].amount,
                                "tender_type": tender[0].type,
                                "tender_name": tender_name,
                                "SId": document_SID
                            },
                            headers: {
                                "accept": "application/json; charset=utf-8;",
                                "Access-Control-Allow-Origin": "*"
                            }
                        };
                        $http(reqSettings).then(function (response) {
                            waitingDialog.show('Siga las instrucciones de la ventana identificada como POS transbank.....');
                            try {
                                var responseTB = JSON.parse(response.data);
                                console.log(responseTB);

                                if (responseTB.code == 0) {

                                    if (responseTB.invc_sid == DocumentPersistedData.DocumentInformation.Sid) {
                                        blnreintentar = false;
                                        $log.log("codigo de autorizacion: " + responseTB.authorization_code);
                                        var newTender = ModelService.create('Tender'); // create new tender object
                                        newTender.taken = tender[0].amount;
                                        newTender.document_sid = responseTB.invc_sid;
                                        newTender.tender_type = responseTB.tender_type;
                                        newTender.authorization_code = responseTB.authorization_code; // set authorization code based on return authcode 
                                        newTender.tender_name = "TB_" + responseTB.tender_name;

                                        var wait = $scope.addNewTender(newTender);
                                        $window.history.pushState(null, null, $window.location.href.split('?')[0]);
                                        wait.then(function (data) {
                                            deferred.resolve();
                                            $state.go($state.current, {}, {
                                                reload: true
                                            })
                                        }).catch(function (err) {
                                            console.log(err);
                                            deferred.reject(err);
                                        });
                                    }
                                }
                            } catch (err) {
                                alert('Un error ha ocurrido en el proceso de registro del pago:' + err.message);
                            }
                            setTimeout(function () {
                                waitingDialog.hide();
                            }, secTimer);
                        }, function (error) {
                            setTimeout(function () {
                                waitingDialog.hide();
                            }, secTimer);
                            alert("Ocurrió un error al tratar de conectarse");
                            $log.log("Error al buscar respuesta en el servidor");
                            $log.log(error);
                        });
                        $log.log("en el tipo de pago");

                    } else {

                        scope.addTender();
                        deferred.resolve();
                    }
                } catch (err) {
                    alert('Un error ha ocurrido en el proceso de registro del pago:' + err.message);
                }
            } else {
                scope.addTender();
                deferred.resolve();
            }

            $log.log("fin revision tipo de pago");
        }

        return deferred.promise;
    } //END addTBTender

    $scope.voidTBTender = function (thisTransactionTender, $index, TipoButtom) {

        scope = ExternalDataService.scope;
        $scope.$log = $log;

        if (thisTransactionTender.tender_name == "OnePay") {

            try {
                var vOcc = thisTransactionTender.eftdata0.split('¥')[0];
                var vNroCarrito = thisTransactionTender.eftdata0.split('¥')[1];
                var vOrdenCompra = thisTransactionTender.eftdata0.split('¥')[2];
                var vNroCuotas = thisTransactionTender.eftdata0.split('¥')[3];
                var vMontoCuota = thisTransactionTender.eftdata0.split('¥')[4];
                $log.log(new Date().getHours() + ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Llamando servicio que reversa el pago");
                var vGet = {
                    method: "POST",
                    url: "http://192.168.100.61/WebApp1/OnePay/RefundCreate",
                    dataType: 'json',
                    data: '{ "strAmount":"' + thisTransactionTender.amount + '", "occ": "' + vOcc + '","externalUniqueNumber":"' + vNroCarrito + '","authorizationCode":"' + thisTransactionTender.authorization_code + '","strTransactionSID":"' + thisTransactionTender.sid + '" }',
                    headers: {
                        "Content-Type": "application/json"
                    }
                }
                $http(vGet).then(
                    function (response, status) {

                        $log.log(new Date().getHours() + ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Respuesta: " + response.data);
                        var opStatus = response.data.split('&')[0];
                        if (opStatus == "REFOUNDED") {
                            var TransactionSID = response.data.split('&')[1];
                            scope.voidTender(TransactionSID, $index, TipoButtom);
                        } else {
                            alert(response.data.split('&')[1]);
                        }
                    },
                    function (response, status) {
                        $window.alert("Error llamando al servicio que anula el pago:" + response.Message);
                    });
            } catch (err) {
                alert('Un error ha ocurrido en el proceso de anulación del pago:' + err.message);
            }


        } else
            scope.voidTender(thisTransactionTender.sid, $index, TipoButtom);
        //scope.voidTender(TenderSID,$index,TipoButtom)
        //alert($window.location.href.split('?')[0]);

        //$window.history.pushState({}, $window.location.href.split('?')[0]);
    } //END voidTBTender

}]);


prismApp.controller("transBankPaymentResultCtrl", ["$scope", "$q", "$location", "$state", "DocumentPersistedData", "ModelService", "ExternalDataService", "$window", "$log", function ($scope, $q, $location, $state, DocumentPersistedData, ModelService, ExternalDataService, $window, $log) {


        $scope.addNewTender = function (e) {

            var n = ModelService.create("Tender");
            for (var $q in e) n[$q] = e[$q];
            var wait = n.insert({
                document_sid: e.document_sid
            });
            return wait;

        };

        $scope.onLoaPage = function () {

            var d = $q.defer();
            var status = $location.search().OPStatus;
            var amount = $location.search().OPAmt;
            var AuthCode = $location.search().OPAut;
            var occ = $location.search().OPocc;
            var NroCarrito = $location.search().OPExtUniNum;
            var OrdenCompra = $location.search().OPBuyOrder;
            var NroCuotas = $location.search().OPInsNum;
            var MontoCuota = $location.search().OPInsAmt;
            var IssueAt = $location.search().OPIssueAt;
            $scope.$log = $log;

            var document = [],
                documentParams = {
                    sid: DocumentPersistedData.DocumentInformation.Sid,
                    cols: '*'
                },
                scope = ExternalDataService.scope;
            var sid = scope.document.sid;
            //scope.setTender('CreditCard');
            if (status != undefined) {
                switch (status) {
                    case 'PRE_AUTHORIZED':


                        var newTender = ModelService.create('Tender'); // create new tender object
                        newTender.taken = amount;
                        newTender.document_sid = sid;
                        newTender.tender_type = 2; // set tender type to 2 for Credit
                        newTender.authorization_code = AuthCode; // set authorization code based on return authcode 
                        newTender.tender_name = "OnePay";

                        newTender.eftdata0 = occ + "¥" + NroCarrito + "¥" + OrdenCompra + "¥" + NroCuotas + "¥" + MontoCuota;


                        var wait = $scope.addNewTender(newTender);
                        $window.history.pushState(null, null, $window.location.href.split('?')[0]);
                        wait.then(function (data) {
                            d.resolve();
                            $state.go($state.current, {}, {
                                reload: true
                            })
                        }).catch(function (err) {
                            console.log(err);
                            d.reject(err);
                        });


                        break;
                    case "CANCELLED_BY_USER":
                        $log.log(new Date().getHours() + ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Respuesta: Operación cancelada por el cliente.");
                        break;
                    case "REJECTED":
                        $log.log(new Date().getHours() + ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Respuesta: Operación rechazada por el cliente.");
                        break;
                    case "REVERSED":
                        $log.log(new Date().getHours() + ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Respuesta: Operación reversada por el cliente.");
                        break;
                    case "REVERSE_NOT_COMPLETE":
                        $log.log(new Date().getHours() + ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Respuesta: Operación reversada no completada por el cliente.");
                        break;
                    case "REVERSE_FAILED":
                        $log.log(new Date().getHours() + ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Respuesta: Operación reversada fallida por el cliente.");
                        break;
                    default:
                        alert('Error: ' + status);
                }

                //alert('Funcion OnLoad:' + status);

                //$window.location.reload();
            }


        }; // END onloadPayment
    }

]);