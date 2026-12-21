#include <string>
extern "C"{
#include "./Network/example_http_client_util.h"
}

#include "RequestInitializer.h"
namespace sw = software;
#include "./Network/network_constants.h"
namespace nwc = network_constants;

void sw::InitializeRequest(EXAMPLE_HTTP_REQUEST_T& request, const std::string& name, const std::string& room){
    request.hostname = nwc::HOST;
    request.port = nwc::PORT;
    std::string url_string = "api/room/preset?room_id=" + room + "&preset=" + name;
    const char* url_c_string{url_string.c_str()};
    request.url = url_c_string;
}