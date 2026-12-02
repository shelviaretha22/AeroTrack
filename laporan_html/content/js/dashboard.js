/*
   Licensed to the Apache Software Foundation (ASF) under one or more
   contributor license agreements.  See the NOTICE file distributed with
   this work for additional information regarding copyright ownership.
   The ASF licenses this file to You under the Apache License, Version 2.0
   (the "License"); you may not use this file except in compliance with
   the License.  You may obtain a copy of the License at

       http://www.apache.org/licenses/LICENSE-2.0

   Unless required by applicable law or agreed to in writing, software
   distributed under the License is distributed on an "AS IS" BASIS,
   WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
   See the License for the specific language governing permissions and
   limitations under the License.
*/
var showControllersOnly = false;
var seriesFilter = "";
var filtersOnlySampleSeries = true;

/*
 * Add header in statistics table to group metrics by category
 * format
 *
 */
function summaryTableHeader(header) {
    var newRow = header.insertRow(-1);
    newRow.className = "tablesorter-no-sort";
    var cell = document.createElement('th');
    cell.setAttribute("data-sorter", false);
    cell.colSpan = 1;
    cell.innerHTML = "Requests";
    newRow.appendChild(cell);

    cell = document.createElement('th');
    cell.setAttribute("data-sorter", false);
    cell.colSpan = 3;
    cell.innerHTML = "Executions";
    newRow.appendChild(cell);

    cell = document.createElement('th');
    cell.setAttribute("data-sorter", false);
    cell.colSpan = 7;
    cell.innerHTML = "Response Times (ms)";
    newRow.appendChild(cell);

    cell = document.createElement('th');
    cell.setAttribute("data-sorter", false);
    cell.colSpan = 1;
    cell.innerHTML = "Throughput";
    newRow.appendChild(cell);

    cell = document.createElement('th');
    cell.setAttribute("data-sorter", false);
    cell.colSpan = 2;
    cell.innerHTML = "Network (KB/sec)";
    newRow.appendChild(cell);
}

/*
 * Populates the table identified by id parameter with the specified data and
 * format
 *
 */
function createTable(table, info, formatter, defaultSorts, seriesIndex, headerCreator) {
    var tableRef = table[0];

    // Create header and populate it with data.titles array
    var header = tableRef.createTHead();

    // Call callback is available
    if(headerCreator) {
        headerCreator(header);
    }

    var newRow = header.insertRow(-1);
    for (var index = 0; index < info.titles.length; index++) {
        var cell = document.createElement('th');
        cell.innerHTML = info.titles[index];
        newRow.appendChild(cell);
    }

    var tBody;

    // Create overall body if defined
    if(info.overall){
        tBody = document.createElement('tbody');
        tBody.className = "tablesorter-no-sort";
        tableRef.appendChild(tBody);
        var newRow = tBody.insertRow(-1);
        var data = info.overall.data;
        for(var index=0;index < data.length; index++){
            var cell = newRow.insertCell(-1);
            cell.innerHTML = formatter ? formatter(index, data[index]): data[index];
        }
    }

    // Create regular body
    tBody = document.createElement('tbody');
    tableRef.appendChild(tBody);

    var regexp;
    if(seriesFilter) {
        regexp = new RegExp(seriesFilter, 'i');
    }
    // Populate body with data.items array
    for(var index=0; index < info.items.length; index++){
        var item = info.items[index];
        if((!regexp || filtersOnlySampleSeries && !info.supportsControllersDiscrimination || regexp.test(item.data[seriesIndex]))
                &&
                (!showControllersOnly || !info.supportsControllersDiscrimination || item.isController)){
            if(item.data.length > 0) {
                var newRow = tBody.insertRow(-1);
                for(var col=0; col < item.data.length; col++){
                    var cell = newRow.insertCell(-1);
                    cell.innerHTML = formatter ? formatter(col, item.data[col]) : item.data[col];
                }
            }
        }
    }

    // Add support of columns sort
    table.tablesorter({sortList : defaultSorts});
}

$(document).ready(function() {

    // Customize table sorter default options
    $.extend( $.tablesorter.defaults, {
        theme: 'blue',
        cssInfoBlock: "tablesorter-no-sort",
        widthFixed: true,
        widgets: ['zebra']
    });

    var data = {"OkPercent": 100.0, "KoPercent": 0.0};
    var dataset = [
        {
            "label" : "FAIL",
            "data" : data.KoPercent,
            "color" : "#FF6347"
        },
        {
            "label" : "PASS",
            "data" : data.OkPercent,
            "color" : "#9ACD32"
        }];
    $.plot($("#flot-requests-summary"), dataset, {
        series : {
            pie : {
                show : true,
                radius : 1,
                label : {
                    show : true,
                    radius : 3 / 4,
                    formatter : function(label, series) {
                        return '<div style="font-size:8pt;text-align:center;padding:2px;color:white;">'
                            + label
                            + '<br/>'
                            + Math.round10(series.percent, -2)
                            + '%</div>';
                    },
                    background : {
                        opacity : 0.5,
                        color : '#000'
                    }
                }
            }
        },
        legend : {
            show : true
        }
    });

    // Creates APDEX table
    createTable($("#apdexTable"), {"supportsControllersDiscrimination": true, "overall": {"data": [0.041666666666666664, 500, 1500, "Total"], "isController": false}, "titles": ["Apdex", "T (Toleration threshold)", "F (Frustration threshold)", "Label"], "items": [{"data": [0.0, 500, 1500, "GET Dashboard"], "isController": false}, {"data": [0.0, 500, 1500, "GET Export PDF"], "isController": false}, {"data": [0.0, 500, 1500, "POST Login"], "isController": false}, {"data": [0.1, 500, 1500, "GET Export PDF-1"], "isController": false}, {"data": [0.2, 500, 1500, "GET Login"], "isController": false}, {"data": [0.06, 500, 1500, "GET Filter Lokasi T1-0"], "isController": false}, {"data": [0.0, 500, 1500, "GET Filter Lokasi T1-1"], "isController": false}, {"data": [0.0, 500, 1500, "POST Login-0"], "isController": false}, {"data": [0.2, 500, 1500, "GET Kontrak"], "isController": false}, {"data": [0.0, 500, 1500, "POST Login-1"], "isController": false}, {"data": [0.2, 500, 1500, "GET Export PDF-0"], "isController": false}, {"data": [0.0, 500, 1500, "GET Filter Lokasi T1"], "isController": false}]}, function(index, item){
        switch(index){
            case 0:
                item = item.toFixed(3);
                break;
            case 1:
            case 2:
                item = formatDuration(item);
                break;
        }
        return item;
    }, [[0, 0]], 3);

    // Create statistics table
    createTable($("#statisticsTable"), {"supportsControllersDiscrimination": true, "overall": {"data": ["Total", 120, 0, 0.0, 4517.433333333334, 530, 9373, 4222.0, 8729.2, 9071.6, 9364.6, 6.263048016701462, 154.89422951461378, 2.3703047527400836], "isController": false}, "titles": ["Label", "#Samples", "FAIL", "Error %", "Average", "Min", "Max", "Median", "90th pct", "95th pct", "99th pct", "Transactions/s", "Received", "Sent"], "items": [{"data": ["GET Dashboard", 5, 0, 0.0, 3742.0, 2270, 4963, 3938.0, 4963.0, 4963.0, 4963.0, 0.37436358191075175, 27.549723087938006, 0.3107510201407607], "isController": false}, {"data": ["GET Export PDF", 5, 0, 0.0, 5486.2, 1806, 8282, 5908.0, 8282.0, 8282.0, 8282.0, 0.41135335252982314, 8.039869138214726, 0.10765888523241465], "isController": false}, {"data": ["POST Login", 5, 0, 0.0, 7320.4, 4260, 9207, 7531.0, 9207.0, 9207.0, 9207.0, 0.325796572620056, 24.680681179546493, 0.599096627190982], "isController": false}, {"data": ["GET Export PDF-1", 5, 0, 0.0, 3322.4, 1098, 4782, 3777.0, 4782.0, 4782.0, 4782.0, 0.4367956669869835, 7.899859133397397, 0.05161355049357911], "isController": false}, {"data": ["GET Login", 5, 0, 0.0, 2077.0, 1005, 3314, 1958.0, 3314.0, 3314.0, 3314.0, 0.6962818548948615, 12.592910110012532, 0.08227549261941233], "isController": false}, {"data": ["GET Filter Lokasi T1-0", 25, 0, 0.0, 3525.3200000000006, 903, 5141, 3904.0, 5083.0, 5126.3, 5141.0, 1.710454296661193, 2.495526092980296, 0.3290620082443897], "isController": false}, {"data": ["GET Filter Lokasi T1-1", 25, 0, 0.0, 3917.88, 1856, 5210, 3972.0, 5047.8, 5168.0, 5210.0, 1.506114826194349, 27.23949861437436, 0.1779686464546057], "isController": false}, {"data": ["POST Login-0", 5, 0, 0.0, 3266.6, 1649, 4767, 3168.0, 4767.0, 4767.0, 4767.0, 0.45708017186214467, 0.9891500594204223, 0.4610974780601517], "isController": false}, {"data": ["GET Kontrak", 5, 0, 0.0, 2554.2, 530, 5210, 2350.0, 5210.0, 5210.0, 5210.0, 0.502563071665494, 58.211429069504476, 0.41618504372298726], "isController": false}, {"data": ["POST Login-1", 5, 0, 0.0, 4053.4, 2611, 5057, 4362.0, 5057.0, 5057.0, 5057.0, 0.36501679077237553, 26.861885060775293, 0.3029924532778508], "isController": false}, {"data": ["GET Export PDF-0", 5, 0, 0.0, 2162.8, 707, 3499, 2130.0, 3499.0, 3499.0, 3499.0, 0.6782419967444384, 0.9895444757189366, 0.09736481789202388], "isController": false}, {"data": ["GET Filter Lokasi T1", 25, 0, 0.0, 7443.4800000000005, 2959, 9373, 8670.0, 9234.0, 9361.0, 9373.0, 1.405283867341203, 27.466163399381678, 0.4364065134907251], "isController": false}]}, function(index, item){
        switch(index){
            // Errors pct
            case 3:
                item = item.toFixed(2) + '%';
                break;
            // Mean
            case 4:
            // Mean
            case 7:
            // Median
            case 8:
            // Percentile 1
            case 9:
            // Percentile 2
            case 10:
            // Percentile 3
            case 11:
            // Throughput
            case 12:
            // Kbytes/s
            case 13:
            // Sent Kbytes/s
                item = item.toFixed(2);
                break;
        }
        return item;
    }, [[0, 0]], 0, summaryTableHeader);

    // Create error table
    createTable($("#errorsTable"), {"supportsControllersDiscrimination": false, "titles": ["Type of error", "Number of errors", "% in errors", "% in all samples"], "items": []}, function(index, item){
        switch(index){
            case 2:
            case 3:
                item = item.toFixed(2) + '%';
                break;
        }
        return item;
    }, [[1, 1]]);

        // Create top5 errors by sampler
    createTable($("#top5ErrorsBySamplerTable"), {"supportsControllersDiscrimination": false, "overall": {"data": ["Total", 120, 0, "", "", "", "", "", "", "", "", "", ""], "isController": false}, "titles": ["Sample", "#Samples", "#Errors", "Error", "#Errors", "Error", "#Errors", "Error", "#Errors", "Error", "#Errors", "Error", "#Errors"], "items": [{"data": [], "isController": false}, {"data": [], "isController": false}, {"data": [], "isController": false}, {"data": [], "isController": false}, {"data": [], "isController": false}, {"data": [], "isController": false}, {"data": [], "isController": false}, {"data": [], "isController": false}, {"data": [], "isController": false}, {"data": [], "isController": false}, {"data": [], "isController": false}, {"data": [], "isController": false}]}, function(index, item){
        return item;
    }, [[0, 0]], 0);

});
